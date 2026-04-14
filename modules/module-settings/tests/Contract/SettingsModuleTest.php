<?php

namespace Modules\Settings\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Rbac\Models\Role;
use Modules\Settings\Models\Setting;
use Modules\Settings\Module;
use Tests\TestCase;

/**
 * Contract tests for module-settings (FR-SETTINGS-* + Ch.7.21 + Ch.4.7).
 */
class SettingsModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-settings', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('settings.updated', $m->emits());
        $this->assertContains('settings:view', $m->permissions());
        $this->assertContains('settings:update', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(4, $m->routes());
    }

    // ------------------------------------------------------------------
    // 2. GET /api/settings only returns is_public=true keys with cast values
    // ------------------------------------------------------------------

    public function test_public_get_returns_only_public_keys(): void
    {
        Setting::create(['key' => 'public_key',  'value' => 'hello', 'type' => 'string', 'is_public' => true]);
        Setting::create(['key' => 'private_key', 'value' => 'secret', 'type' => 'string', 'is_public' => false]);

        $response = $this->getJson('/api/settings');

        $response->assertOk();
        $data = $response->json();

        $this->assertArrayHasKey('public_key', $data);
        $this->assertArrayNotHasKey('private_key', $data);
        $this->assertSame('hello', $data['public_key']);
    }

    // ------------------------------------------------------------------
    // 3. GET /api/settings casts bool correctly (true/false, not '1'/'0')
    // ------------------------------------------------------------------

    public function test_public_get_casts_bool_key_correctly(): void
    {
        Setting::create(['key' => 'flag_on',  'value' => '1', 'type' => 'bool', 'is_public' => true]);
        Setting::create(['key' => 'flag_off', 'value' => '0', 'type' => 'bool', 'is_public' => true]);

        $response = $this->getJson('/api/settings');

        $response->assertOk();
        $data = $response->json();

        $this->assertTrue($data['flag_on']);
        $this->assertFalse($data['flag_off']);
        $this->assertNotSame('1', $data['flag_on']);
        $this->assertNotSame('0', $data['flag_off']);
    }

    // ------------------------------------------------------------------
    // 4. GET /api/settings casts json key correctly
    // ------------------------------------------------------------------

    public function test_public_get_casts_json_key_correctly(): void
    {
        Setting::create([
            'key'       => 'config_json',
            'value'     => json_encode(['a' => 1, 'b' => 2]),
            'type'      => 'json',
            'is_public' => true,
        ]);

        $response = $this->getJson('/api/settings');

        $response->assertOk();
        $data = $response->json();

        $this->assertArrayHasKey('config_json', $data);
        $this->assertIsArray($data['config_json']);
        $this->assertSame(1, $data['config_json']['a']);
        $this->assertSame(2, $data['config_json']['b']);
    }

    // ------------------------------------------------------------------
    // 5. GET /admin/settings — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_admin_get_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/settings')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 6. GET /admin/settings — no settings:view permission → 403
    // ------------------------------------------------------------------

    public function test_admin_get_without_view_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/admin/settings')->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 7. GET /admin/settings returns all settings (including non-public)
    // ------------------------------------------------------------------

    public function test_admin_get_returns_all_settings(): void
    {
        Setting::create(['key' => 'pub_key',  'value' => 'pub',  'type' => 'string', 'is_public' => true]);
        Setting::create(['key' => 'priv_key', 'value' => 'priv', 'type' => 'string', 'is_public' => false]);

        $user = $this->makeUserWithPermissions(['settings:view']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/admin/settings');

        $response->assertOk();
        $data = $response->json();

        $this->assertArrayHasKey('items', $data);
        $keys = array_column($data['items'], 'key');
        $this->assertContains('pub_key', $keys);
        $this->assertContains('priv_key', $keys);
    }

    // ------------------------------------------------------------------
    // 8. PUT /admin/settings — no settings:update permission → 403
    // ------------------------------------------------------------------

    public function test_admin_put_without_update_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/admin/settings', ['site_name' => 'Test'])->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 9. PUT /admin/settings — bulk update succeeds and returns updated map
    // ------------------------------------------------------------------

    public function test_admin_put_bulk_updates_and_returns_map(): void
    {
        Setting::create(['key' => 'site_name', 'value' => 'Old Name', 'type' => 'string', 'is_public' => true]);
        Setting::create(['key' => 'tax_rate',  'value' => '0.05',     'type' => 'float',  'is_public' => false]);

        $user = $this->makeUserWithPermissions(['settings:update']);
        Sanctum::actingAs($user);

        $response = $this->putJson('/admin/settings', [
            'site_name' => 'New Name',
            'tax_rate'  => '0.07',
        ]);

        $response->assertOk();
        $data = $response->json();

        $this->assertArrayHasKey('site_name', $data);
        $this->assertArrayHasKey('tax_rate', $data);
        $this->assertSame('New Name', $data['site_name']);
        $this->assertEqualsWithDelta(0.07, $data['tax_rate'], 0.0001);

        $this->assertDatabaseHas('settings', ['key' => 'site_name', 'value' => 'New Name']);
    }

    // ------------------------------------------------------------------
    // 10. PUT /admin/settings — same value does NOT emit settings.updated
    // ------------------------------------------------------------------

    public function test_admin_put_same_value_does_not_emit(): void
    {
        Setting::create(['key' => 'site_name', 'value' => 'Same Name', 'type' => 'string', 'is_public' => true]);

        Event::fake();

        $user = $this->makeUserWithPermissions(['settings:update']);
        Sanctum::actingAs($user);

        $this->putJson('/admin/settings', ['site_name' => 'Same Name']);

        Event::assertNotDispatched('settings.updated');
    }

    // ------------------------------------------------------------------
    // 11. DELETE /admin/settings/{key} — success + emits settings.updated
    // ------------------------------------------------------------------

    public function test_admin_delete_key_succeeds_and_emits(): void
    {
        Event::fake();

        Setting::create(['key' => 'to_delete', 'value' => 'bye', 'type' => 'string', 'is_public' => false]);

        $user = $this->makeUserWithPermissions(['settings:update']);
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/admin/settings/to_delete');

        $response->assertOk();
        $response->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('settings', ['key' => 'to_delete']);

        Event::assertDispatched('settings.updated', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return in_array('to_delete', $payload['changed_keys'] ?? [], true);
        });
    }

    // ------------------------------------------------------------------
    // 12. DELETE /admin/settings/{key} — non-existent key → 404 RESOURCE_NOT_FOUND
    // ------------------------------------------------------------------

    public function test_admin_delete_nonexistent_key_returns_404(): void
    {
        $user = $this->makeUserWithPermissions(['settings:update']);
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/admin/settings/does_not_exist');

        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    private function makeUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $slug = 'settings_role_'.uniqid();
        $role = Role::create(['name' => 'Settings Role', 'slug' => $slug]);

        foreach ($permissions as $perm) {
            $role->permissions()->create(['permission_key' => $perm]);
        }

        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
