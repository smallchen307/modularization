<?php

namespace Modules\Dashboard\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Dashboard\DashboardRegistry;
use Modules\Dashboard\Module;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

class DashboardModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DashboardRegistry::flush();
    }

    protected function tearDown(): void
    {
        DashboardRegistry::flush();
        parent::tearDown();
    }

    public function test_module_manifest(): void
    {
        $m = new Module;
        $this->assertSame('module-dashboard', $m->code());
        $this->assertSame(['module-auth'], $m->dependencies());
        $this->assertSame(['module-rbac-basic'], $m->optionalDependencies());
        $this->assertSame([], $m->emits());
        $this->assertContains('dashboard:view', $m->permissions());
    }

    public function test_api_stats_requires_auth(): void
    {
        $this->getJson('/api/dashboard/stats')->assertStatus(401);
    }

    public function test_api_stats_requires_dashboard_view_permission(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/dashboard/stats')->assertStatus(403);
    }

    public function test_api_stats_returns_empty_when_no_cards_and_no_perms(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['dashboard:view']));
        $response = $this->getJson('/api/dashboard/stats');
        $response->assertOk();
        $response->assertJson(['items' => []]);
    }

    public function test_card_without_permission_is_always_visible(): void
    {
        DashboardRegistry::registerCard('visitors', '訪客', fn () => 42);

        Sanctum::actingAs($this->userWithPermissions(["dashboard:view"]));
        $response = $this->getJson('/api/dashboard/stats');
        $response->assertOk();
        $response->assertJsonPath('items.0.key', 'visitors');
        $response->assertJsonPath('items.0.value', 42);
    }

    public function test_card_with_permission_hidden_from_user_lacking_it(): void
    {
        DashboardRegistry::registerCard('revenue', '營收', fn () => 999, permission: 'billing:view');

        Sanctum::actingAs($this->userWithPermissions(["dashboard:view"]));
        $response = $this->getJson('/api/dashboard/stats');
        $response->assertOk();
        $response->assertExactJson(['items' => []]);
    }

    public function test_card_with_permission_shown_to_authorised_user(): void
    {
        DashboardRegistry::registerCard('revenue', '營收', fn () => 999, permission: 'billing:view');

        Sanctum::actingAs($this->userWithPermissions(['dashboard:view', 'billing:view']));
        $response = $this->getJson('/api/dashboard/stats');
        $response->assertOk();
        $response->assertJsonPath('items.0.key', 'revenue');
        $response->assertJsonPath('items.0.value', 999);
    }

    public function test_card_callback_is_invoked_each_request(): void
    {
        $count = 0;
        DashboardRegistry::registerCard('calls', 'Calls', function () use (&$count) {
            return ++$count;
        });

        Sanctum::actingAs($this->userWithPermissions(["dashboard:view"]));
        $this->getJson('/api/dashboard/stats')->assertJsonPath('items.0.value', 1);
        $this->getJson('/api/dashboard/stats')->assertJsonPath('items.0.value', 2);
    }

    public function test_chart_404_when_not_registered(): void
    {
        Sanctum::actingAs($this->userWithPermissions(["dashboard:view"]));
        $response = $this->getJson('/api/dashboard/charts/missing');
        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    public function test_chart_403_when_permission_missing(): void
    {
        DashboardRegistry::registerChart('signups', '註冊', 'line', fn () => ['labels' => [], 'data' => []], permission: 'users:view');
        Sanctum::actingAs($this->userWithPermissions(["dashboard:view"]));

        // Unified 404 to avoid chart-key enumeration oracle
        $response = $this->getJson('/api/dashboard/charts/signups');
        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    public function test_chart_returns_payload_when_authorised(): void
    {
        DashboardRegistry::registerChart(
            'signups',
            '註冊',
            'bar',
            fn () => ['labels' => ['Mon', 'Tue'], 'data' => [3, 5]],
        );

        Sanctum::actingAs($this->userWithPermissions(["dashboard:view"]));
        $response = $this->getJson('/api/dashboard/charts/signups');
        $response->assertOk();
        $response->assertJsonPath('type', 'bar');
        $response->assertJsonPath('data.labels.0', 'Mon');
        $response->assertJsonPath('data.data.1', 5);
    }

    public function test_chart_rejects_invalid_type_at_registration(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        DashboardRegistry::registerChart('bad', 'Bad', 'doughnut', fn () => []);
    }

    public function test_chart_route_slug_rejects_bad_keys(): void
    {
        Sanctum::actingAs($this->userWithPermissions(["dashboard:view"]));
        // Uppercase key should not match the route regex -> 404
        $this->getJson('/api/dashboard/charts/BAD_KEY')->assertStatus(404);
    }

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
}
