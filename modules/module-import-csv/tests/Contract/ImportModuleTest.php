<?php

namespace Modules\Import\Tests\Contract;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Modules\Crud\ResourceManifest;
use Modules\Crud\ResourceRegistry;
use Modules\Import\Module;
use Modules\Import\Services\CsvParser;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-import-csv (FR-IMPORT-001..008).
 */
class ImportModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        ResourceRegistry::flush();

        if (!Schema::hasTable('customers')) Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        ResourceRegistry::register(new ResourceManifest(
            resourceKey: 'customers',
            label: '客戶',
            modelClass: \Modules\Crud\Tests\Support\Customer::class,
            fields: [
                'name'   => ['type' => 'string', 'required' => true, 'searchable' => true, 'sortable' => true, 'rules' => ['string', 'max:120']],
                'email'  => ['type' => 'string', 'required' => true, 'searchable' => true, 'rules' => ['email']],
                'status' => ['type' => 'string', 'filterable' => true, 'sortable' => true, 'rules' => ['in:active,suspended']],
            ],
        ));
    }

    protected function tearDown(): void
    {
        ResourceRegistry::flush();
        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-import-csv', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-crud-pages', $m->dependencies());
        $this->assertContains('import.completed', $m->emits());
        $this->assertContains('import.failed', $m->emits());
        $this->assertContains('imports:view', $m->permissions());
        $this->assertContains('imports:create', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(3, $m->routes());
    }

    // ------------------------------------------------------------------
    // 2. CsvParser handles UTF-8 BOM correctly
    // ------------------------------------------------------------------

    public function test_csv_parser_strips_utf8_bom(): void
    {
        $csv  = "\xEF\xBB\xBFname,email,status\nAlice,alice@example.com,active\n";
        $path = $this->writeTempCsv($csv);

        $result = (new CsvParser)->parse($path);

        $this->assertSame(['name', 'email', 'status'], $result['headers']);
        $this->assertCount(1, $result['rows']);
        $this->assertSame('Alice', $result['rows'][0][0]);
    }

    // ------------------------------------------------------------------
    // 3. CsvParser handles empty/short rows (pad to header length)
    // ------------------------------------------------------------------

    public function test_csv_parser_handles_empty_columns(): void
    {
        $csv  = "name,email,status\nBob,,\n";
        $path = $this->writeTempCsv($csv);

        $result = (new CsvParser)->parse($path);

        $this->assertSame(['name', 'email', 'status'], $result['headers']);
        $this->assertCount(1, $result['rows']);
        $this->assertSame(['Bob', '', ''], $result['rows'][0]);
    }

    // ------------------------------------------------------------------
    // 4. PreviewImport: known headers are matched=true
    // ------------------------------------------------------------------

    public function test_preview_import_matches_known_headers(): void
    {
        $manifest = ResourceRegistry::get('customers');
        $csv      = "name,email,status\nAlice,alice@example.com,active\n";
        $path     = $this->writeTempCsv($csv);

        $action = new \Modules\Import\Actions\PreviewImport(new CsvParser);
        $result = $action->handle($manifest, $path);

        $this->assertSame(['name', 'email', 'status'], $result['headers']);
        $this->assertSame(1, $result['total_rows']);

        foreach ($result['mapping'] as $m) {
            $this->assertTrue($m['matched'], "Column '{$m['csv_column']}' should be matched");
        }
    }

    // ------------------------------------------------------------------
    // 5. PreviewImport: unknown headers are matched=false
    // ------------------------------------------------------------------

    public function test_preview_import_unknown_header_is_not_matched(): void
    {
        $manifest = ResourceRegistry::get('customers');
        $csv      = "name,email,unknown_col\nAlice,alice@example.com,foo\n";
        $path     = $this->writeTempCsv($csv);

        $action = new \Modules\Import\Actions\PreviewImport(new CsvParser);
        $result = $action->handle($manifest, $path);

        $unknownMapping = collect($result['mapping'])->firstWhere('csv_column', 'unknown_col');
        $this->assertNotNull($unknownMapping);
        $this->assertFalse($unknownMapping['matched']);
        $this->assertNull($unknownMapping['model_field']);
    }

    // ------------------------------------------------------------------
    // 6. POST /admin/{resourceKey}/import/preview  401 (unauthenticated)
    // ------------------------------------------------------------------

    public function test_preview_requires_authentication(): void
    {
        $file = $this->makeCsvUpload("name,email,status\nAlice,a@a.com,active\n");
        $this->postJson('/admin/customers/import/preview', ['file' => $file])
             ->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 7. POST /admin/{resourceKey}/import/preview  403 (no permission)
    // ------------------------------------------------------------------

    public function test_preview_requires_imports_create_permission(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $file = $this->makeCsvUpload("name,email,status\nAlice,a@a.com,active\n");
        $this->postJson('/admin/customers/import/preview', ['file' => $file])
             ->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 8. POST /admin/{nonexistent}/import/preview  404 RESOURCE_NOT_FOUND
    // ------------------------------------------------------------------

    public function test_preview_unknown_resource_returns_404(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['imports:create']));
        $file = $this->makeCsvUpload("name,email\nAlice,a@a.com\n");
        $response = $this->postJson('/admin/nonexistent/import/preview', ['file' => $file]);
        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    // ------------------------------------------------------------------
    // 9. POST /admin/{resourceKey}/import/preview success
    // ------------------------------------------------------------------

    public function test_preview_returns_mapping_and_preview_rows(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['imports:create']));
        $csv  = "name,email,status\nAlice,alice@example.com,active\nBob,bob@example.com,suspended\n";
        $file = $this->makeCsvUpload($csv);

        $response = $this->postJson('/admin/customers/import/preview', ['file' => $file]);
        $response->assertOk();

        $response->assertJsonStructure([
            'headers',
            'mapping' => [['csv_column', 'model_field', 'matched', 'sample_values']],
            'total_rows',
            'validation_preview',
        ]);

        $this->assertSame(2, $response->json('total_rows'));
        $this->assertSame(['name', 'email', 'status'], $response->json('headers'));
    }

    // ------------------------------------------------------------------
    // 10. POST confirm — all rows succeed
    // ------------------------------------------------------------------

    public function test_confirm_all_success_rows(): void
    {
        Event::fake();
        Sanctum::actingAs($this->userWithPermissions(['imports:create']));

        $csv  = "name,email,status\nAlice,alice@example.com,active\nBob,bob@example.com,suspended\n";
        $file = $this->makeCsvUpload($csv);

        $response = $this->postJson('/admin/customers/import/confirm', ['file' => $file]);
        $response->assertOk();

        $this->assertSame('completed', $response->json('status'));
        $this->assertSame(2, $response->json('success_rows'));
        $this->assertSame(0, $response->json('failed_rows'));
        $this->assertDatabaseCount('customers', 2);

        Event::assertDispatched('import.completed', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return $payload['success'] === 2 && $payload['failed'] === 0;
        });
    }

    // ------------------------------------------------------------------
    // 11. POST confirm — partial failure
    // ------------------------------------------------------------------

    public function test_confirm_partial_failure_records_errors(): void
    {
        Event::fake();
        Sanctum::actingAs($this->userWithPermissions(['imports:create']));

        // Row 2 has invalid email and row 3 has invalid status — row 1 succeeds
        $csv  = "name,email,status\nAlice,alice@example.com,active\nBob,not-an-email,active\nCarol,carol@example.com,bad-status\n";
        $file = $this->makeCsvUpload($csv);

        $response = $this->postJson('/admin/customers/import/confirm', ['file' => $file]);
        $response->assertOk();

        $this->assertSame('completed', $response->json('status'));
        $this->assertSame(1, $response->json('success_rows'));
        $this->assertSame(2, $response->json('failed_rows'));
        $this->assertNotEmpty($response->json('errors'));
        $this->assertDatabaseCount('customers', 1);

        Event::assertDispatched('import.completed', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return $payload['success'] === 1 && $payload['failed'] === 2;
        });
    }

    // ------------------------------------------------------------------
    // 12. POST confirm — all rows fail
    // ------------------------------------------------------------------

    public function test_confirm_all_rows_fail_gives_zero_success(): void
    {
        Event::fake();
        Sanctum::actingAs($this->userWithPermissions(['imports:create']));

        $csv  = "name,email,status\n,not-an-email,bad\n,also-not-email,worse\n";
        $file = $this->makeCsvUpload($csv);

        $response = $this->postJson('/admin/customers/import/confirm', ['file' => $file]);
        $response->assertOk();

        $this->assertSame('completed', $response->json('status'));
        $this->assertSame(0, $response->json('success_rows'));
        $this->assertSame(2, $response->json('failed_rows'));
        $this->assertDatabaseCount('customers', 0);
    }

    // ------------------------------------------------------------------
    // 13. GET /admin/imports/{id} returns ImportJob
    // ------------------------------------------------------------------

    public function test_show_returns_import_job(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['imports:create', 'imports:view']));

        $csv  = "name,email,status\nAlice,alice@example.com,active\n";
        $file = $this->makeCsvUpload($csv);

        $confirmResponse = $this->postJson('/admin/customers/import/confirm', ['file' => $file]);
        $confirmResponse->assertOk();
        $jobId = $confirmResponse->json('id');

        $response = $this->getJson("/admin/imports/{$jobId}");
        $response->assertOk();
        $response->assertJsonPath('id', $jobId);
        $response->assertJsonPath('resource_key', 'customers');
        $response->assertJsonPath('status', 'completed');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function userWithPermissions(array $perms): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'role', 'slug' => 'r_'.uniqid()]);
        foreach ($perms as $p) {
            $role->permissions()->create(['permission_key' => $p]);
        }
        $user->roles()->attach($role->id);

        return $user->fresh();
    }

    /** Write CSV string to a temp file and return its path. */
    private function writeTempCsv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'csv_test_');
        file_put_contents($path, $content);
        return $path;
    }

    /** Create an UploadedFile fake from raw CSV content. */
    private function makeCsvUpload(string $csvContent): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('import.csv', $csvContent);
    }
}
