<?php

namespace Modules\Export\Tests\Contract;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Modules\Crud\ResourceManifest;
use Modules\Crud\ResourceRegistry;
use Modules\Export\Module;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-export-csv (FR-EXPORT-001..006).
 */
class ExportModuleTest extends TestCase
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

        $this->assertSame('module-export-csv', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-crud-pages', $m->dependencies());
        $this->assertSame([], $m->emits());
        $this->assertFalse($m->isLogOnly());
    }

    // ------------------------------------------------------------------
    // 2. Unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_export_requires_authentication(): void
    {
        $this->getJson('/admin/customers/export')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 3. No export permission → 403
    // ------------------------------------------------------------------

    public function test_export_requires_export_permission(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/admin/customers/export')->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 4. Unknown resource → 404 RESOURCE_NOT_FOUND
    // ------------------------------------------------------------------

    public function test_export_unknown_resource_returns_404(): void
    {
        // User with a permission for the nonexistent resource to skip the 404 guard
        $user = $this->userWithPermissions(['nonexistent:export']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/admin/nonexistent/export');
        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    // ------------------------------------------------------------------
    // 5. Export 2 rows: Content-Type, header row, 2 data rows
    // ------------------------------------------------------------------

    public function test_export_returns_csv_with_correct_content_type_and_rows(): void
    {
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Alice', 'email' => 'alice@example.com', 'status' => 'active']);
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Bob',   'email' => 'bob@example.com',   'status' => 'suspended']);

        $user = $this->userWithPermissions(['customers:export']);
        Sanctum::actingAs($user);

        $response = $this->get('/admin/customers/export');
        $response->assertStatus(200);

        // FR-EXPORT-002: Content-Type must contain text/csv
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        // StreamedResponse requires streamedContent() — getContent() always returns false
        $body = $this->stripBom($response->streamedContent());
        $rows = $this->parseCsv($body);

        // Header row: id always first, then fillable columns
        $this->assertSame(['id', 'name', 'email', 'status'], $rows[0]);
        // 2 data rows (header + 2 = 3 total)
        $this->assertCount(3, $rows);
    }

    // ------------------------------------------------------------------
    // 6. filter[status]=active → only 1 row exported
    // ------------------------------------------------------------------

    public function test_export_respects_filter(): void
    {
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Alice', 'email' => 'alice@example.com', 'status' => 'active']);
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Bob',   'email' => 'bob@example.com',   'status' => 'suspended']);

        $user = $this->userWithPermissions(['customers:export']);
        Sanctum::actingAs($user);

        $response = $this->get('/admin/customers/export?filter[status]=active');
        $response->assertStatus(200);

        $body = $this->stripBom($response->streamedContent());
        $rows = $this->parseCsv($body);

        // header + 1 active row
        $this->assertCount(2, $rows);
        $this->assertSame('Alice', $rows[1][1]); // name is column index 1
    }

    // ------------------------------------------------------------------
    // 7. sort=-name → descending name order
    // ------------------------------------------------------------------

    public function test_export_respects_sort(): void
    {
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Alice',   'email' => 'alice@example.com',   'status' => 'active']);
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Charlie', 'email' => 'charlie@example.com', 'status' => 'active']);
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Bob',     'email' => 'bob@example.com',     'status' => 'active']);

        $user = $this->userWithPermissions(['customers:export']);
        Sanctum::actingAs($user);

        $response = $this->get('/admin/customers/export?sort=-name');
        $response->assertStatus(200);

        $body = $this->stripBom($response->streamedContent());
        $rows = $this->parseCsv($body);

        // Descending: Charlie, Bob, Alice
        $this->assertCount(4, $rows); // header + 3
        $this->assertSame('Charlie', $rows[1][1]);
        $this->assertSame('Bob',     $rows[2][1]);
        $this->assertSame('Alice',   $rows[3][1]);
    }

    // ------------------------------------------------------------------
    // 8. q=Alice → only matching rows exported
    // ------------------------------------------------------------------

    public function test_export_respects_search_query(): void
    {
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Alice', 'email' => 'alice@example.com', 'status' => 'active']);
        \Modules\Crud\Tests\Support\Customer::create(['name' => 'Bob',   'email' => 'bob@example.com',   'status' => 'active']);

        $user = $this->userWithPermissions(['customers:export']);
        Sanctum::actingAs($user);

        $response = $this->get('/admin/customers/export?q=Alice');
        $response->assertStatus(200);

        $body = $this->stripBom($response->streamedContent());
        $rows = $this->parseCsv($body);

        // header + 1 matching row
        $this->assertCount(2, $rows);
        $this->assertSame('Alice', $rows[1][1]);
    }

    public function test_export_sanitizes_csv_injection_payloads(): void
    {
        \Modules\Crud\Tests\Support\Customer::create(['name' => '=HYPERLINK("evil")', 'email' => 'a@a.com', 'status' => 'active']);
        \Modules\Crud\Tests\Support\Customer::create(['name' => '+cmd|calc', 'email' => 'b@b.com', 'status' => 'active']);
        \Modules\Crud\Tests\Support\Customer::create(['name' => '-2+3', 'email' => 'c@c.com', 'status' => 'active']);
        \Modules\Crud\Tests\Support\Customer::create(['name' => '@SUM(1)', 'email' => 'd@d.com', 'status' => 'active']);

        Sanctum::actingAs($this->userWithPermissions(['customers:export']));

        $body = $this->stripBom($this->get('/admin/customers/export')->streamedContent());
        $rows = $this->parseCsv($body);

        foreach (array_slice($rows, 1) as $row) {
            $this->assertStringStartsWith("'", $row[1], 'dangerous value must be prefixed with single quote');
        }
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

    /** Strip UTF-8 BOM from the start of CSV content. */
    private function stripBom(string $content): string
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            return substr($content, 3);
        }
        return $content;
    }

    /** Parse a CSV string into an array of rows (skips blank lines). */
    private function parseCsv(string $content): array
    {
        $rows   = [];
        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        while (($row = fgetcsv($handle)) !== false) {
            if ($row !== [null]) {
                $rows[] = $row;
            }
        }
        fclose($handle);
        return $rows;
    }
}
