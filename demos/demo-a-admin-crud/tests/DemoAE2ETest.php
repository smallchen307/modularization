<?php

namespace Demos\DemoAAdminCrud\Tests;

use App\Models\User;
use Demos\DemoAAdminCrud\Customer;
use Demos\DemoAAdminCrud\DemoAServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Demo A acceptance E2E (spec Ch.14.1):
 *   login → CRUD → upload avatar → export CSV.
 *
 * All five acceptance steps exercised against the real assembled stack
 * (auth + rbac + crud-pages + file-upload + export-csv).
 */
class DemoAE2ETest extends TestCase
{
    use RefreshDatabase;

    /**
     * Register Demo A provider before migrations run — keeps other test
     * suites isolated (Demo A isn't in bootstrap/providers.php globally).
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->register(DemoAServiceProvider::class);
        $this->artisan('migrate', ['--path' => 'demos/demo-a-admin-crud/database/migrations', '--realpath' => false])->run();
    }

    public function test_full_admin_crud_flow(): void
    {
        // Step 1: authenticated admin user with customers permissions
        $admin = $this->adminWith(['customers:view', 'customers:create', 'customers:update', 'customers:delete', 'customers:export']);
        Sanctum::actingAs($admin);

        // Step 2: create
        $create = $this->postJson('/api/customers', [
            'name' => '王小明',
            'phone' => '0912345678',
            'email' => 'ming@example.com',
            'status' => 'active',
        ])->assertSuccessful()->json();

        $id = $create['item']['id'] ?? null;
        $this->assertNotNull($id, 'Expected item.id in crud store response');
        $this->assertDatabaseHas('customers', ['name' => '王小明']);

        // Step 3: list (pagination shape)
        $this->getJson('/api/customers')
            ->assertOk()
            ->assertJsonStructure(['items', 'page', 'per_page', 'total']);

        // Step 4: update
        $this->putJson("/api/customers/{$id}", [
            'name' => '王大明',
            'phone' => '0987654321',
            'status' => 'active',
        ])->assertOk();
        $this->assertSame('王大明', Customer::find($id)->name);

        // Step 5: avatar upload
        Storage::fake('public');
        $upload = $this->postJson('/api/files', [
            'file' => UploadedFile::fake()->image('avatar.jpg', 100, 100),
        ])->assertSuccessful()->json();

        $this->assertNotEmpty($upload['url'] ?? $upload['id'] ?? null);

        // Step 6: export CSV
        $response = $this->get('/admin/customers/export');
        $response->assertOk();
        $this->assertStringContainsString('王大明', $response->streamedContent() ?: $response->getContent());

        // Step 7: delete
        $this->deleteJson("/api/customers/{$id}")->assertSuccessful();
        $this->assertDatabaseMissing('customers', ['id' => $id]);
    }

    public function test_unauthenticated_admin_routes_are_guarded(): void
    {
        $this->getJson('/api/customers')->assertStatus(401);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/customers', ['name' => 'x'])->assertStatus(403);
    }

    private function adminWith(array $perms): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'demo-a-admin', 'slug' => 'demo-a-admin-'.uniqid()]);
        foreach ($perms as $p) {
            $role->permissions()->create(['permission_key' => $p]);
        }
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
