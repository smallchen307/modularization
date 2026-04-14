<?php

namespace Modules\Rbac\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Rbac\Actions\AssignRole;
use Modules\Rbac\Actions\CreateRole;
use Modules\Rbac\Actions\RevokeRole;
use Modules\Rbac\Models\Role;
use Modules\Rbac\Module;
use Modules\Rbac\Services\PermissionChecker;
use Tests\TestCase;

/**
 * Contract tests for module-rbac-basic (FR-RBAC-001..009).
 */
class RbacModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_manifest_matches_spec(): void
    {
        $m = new Module;
        $this->assertSame('module-rbac-basic', $m->code());
        $this->assertSame(['module-auth'], $m->dependencies());
        $this->assertContains('role.created', $m->emits());
        $this->assertContains('user.role_assigned', $m->emits());
    }

    public function test_create_role_with_permissions_emits_event(): void
    {
        Event::fake();
        $role = (new CreateRole)->handle([
            'name' => '編輯',
            'slug' => 'editor',
            'permissions' => ['posts:view', 'posts:create'],
        ]);

        $this->assertSame('editor', $role->slug);
        $this->assertCount(2, $role->permissionKeys());
        $this->assertContains('posts:view', $role->permissionKeys());
        Event::assertDispatched('role.created');
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $role = Role::create(['name' => 'sa', 'slug' => 'sa', 'is_system' => true]);

        Sanctum::actingAs($this->makeSuperAdmin());

        $response = $this->deleteJson("/api/roles/{$role->id}");
        $response->assertStatus(409);
        $response->assertJsonPath('code', 'CONFLICT');
    }

    public function test_assign_role_adds_membership_and_emits_event(): void
    {
        Event::fake();
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Editor', 'slug' => 'editor']);

        (new AssignRole)->handle($user, $role);

        $this->assertTrue($user->fresh()->hasRole('editor'));
        Event::assertDispatched('user.role_assigned');
    }

    public function test_revoke_role_removes_membership(): void
    {
        Event::fake();
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Editor', 'slug' => 'editor']);
        $user->roles()->attach($role->id);

        (new RevokeRole)->handle($user, $role);

        $this->assertFalse($user->fresh()->hasRole('editor'));
        Event::assertDispatched('user.role_revoked');
    }

    public function test_permission_checker_grants_declared_permission(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Viewer', 'slug' => 'viewer']);
        $role->permissions()->create(['permission_key' => 'customers:view']);
        $user->roles()->attach($role->id);

        $this->assertTrue(PermissionChecker::userHas($user->fresh(), 'customers:view'));
        $this->assertFalse(PermissionChecker::userHas($user->fresh(), 'customers:delete'));
    }

    public function test_super_admin_wildcard_grants_everything(): void
    {
        $user = $this->makeSuperAdmin();
        $this->assertTrue(PermissionChecker::userHas($user, 'any:thing'));
        $this->assertTrue(PermissionChecker::userHas($user, 'orders:refund'));
    }

    public function test_gate_before_hook_honors_permission(): void
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Viewer', 'slug' => 'viewer']);
        $role->permissions()->create(['permission_key' => 'customers:view']);
        $user->roles()->attach($role->id);

        $this->assertTrue($user->can('customers:view'));
        $this->assertFalse($user->can('customers:delete'));
    }

    public function test_api_roles_index_requires_permission(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/roles');
        $response->assertStatus(403);
    }

    public function test_api_roles_index_returns_list_shape(): void
    {
        Role::create(['name' => 'A', 'slug' => 'a']);
        Sanctum::actingAs($this->makeSuperAdmin());

        $response = $this->getJson('/api/roles');
        $response->assertOk();
        $response->assertJsonStructure(['items', 'page', 'per_page', 'total']);
    }

    public function test_api_role_create_validates_slug_format(): void
    {
        Sanctum::actingAs($this->makeSuperAdmin());

        $response = $this->postJson('/api/roles', ['name' => 'x', 'slug' => 'Has Space']);
        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    public function test_api_permissions_catalog_returns_installed_modules(): void
    {
        Sanctum::actingAs($this->makeSuperAdmin());

        $response = $this->getJson('/api/permissions');
        $response->assertOk();
        $body = $response->json();
        $this->assertNotEmpty($body['permissions']);
        $keys = collect($body['permissions'])->pluck('key');
        $this->assertTrue($keys->contains('users:view'));   // from module-auth
        $this->assertTrue($keys->contains('roles:view'));   // from module-rbac-basic
    }

    public function test_assign_role_via_api(): void
    {
        $target = User::factory()->create();
        $role = Role::create(['name' => 'Editor', 'slug' => 'editor']);
        Sanctum::actingAs($this->makeSuperAdmin());

        $response = $this->postJson("/api/users/{$target->id}/roles", ['role_id' => $role->id]);
        $response->assertOk();
        $response->assertJsonPath('user_id', $target->id);
        $this->assertTrue($target->fresh()->hasRole('editor'));
    }

    private function makeSuperAdmin(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super_admin', 'is_system' => true]);
        $role->permissions()->create(['permission_key' => '*']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
