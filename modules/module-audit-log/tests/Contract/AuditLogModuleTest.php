<?php

namespace Modules\AuditLog\Tests\Contract;

use App\Core\EventBus;
use App\Core\ModuleRegistry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\AuditLog\Models\AuditLog;
use Modules\AuditLog\Module;
use Modules\AuditLog\Services\AuditRecorder;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-audit-log
 * (FR-AUDIT-001..008 + Ch.7.22 + Ch.32.24 + Ch.34.1.4).
 */
class AuditLogModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest: emits=[], log_only=true, depends=module-auth
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-audit-log', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertEmpty($m->emits(), 'log-only module must declare emits as empty array');
        $this->assertTrue($m->isLogOnly(), 'log_only must be true');
        $this->assertArrayHasKey('resource.created', $m->listens());
        $this->assertArrayHasKey('resource.updated', $m->listens());
        $this->assertArrayHasKey('resource.deleted', $m->listens());
        $this->assertContains('audit_log:view', $m->permissions());
        $this->assertCount(1, $m->routes());
        $this->assertCount(1, $m->navigation());
    }

    // ------------------------------------------------------------------
    // 2. preflight does NOT report log-only-but-emits error
    // ------------------------------------------------------------------

    public function test_preflight_passes_for_log_only_module(): void
    {
        $registry = new ModuleRegistry;
        // Register required dependency first.
        $registry->register(app(\Modules\Auth\Module::class));
        $registry->register(new Module);

        $errors = $registry->preflight();

        $logOnlyErrors = array_filter($errors, fn ($e) => str_contains($e, 'log-only'));

        $this->assertEmpty($logOnlyErrors, 'preflight must not report log-only violation for module-audit-log');
    }

    // ------------------------------------------------------------------
    // 3. AuditRecorder::write produces AuditLog row
    // ------------------------------------------------------------------

    public function test_audit_recorder_write_creates_row(): void
    {
        $recorder = app(AuditRecorder::class);

        $log = $recorder->write('resource.created', [
            'resource_type' => 'product',
            'resource_id'   => 42,
            'user_id'       => null,
        ]);

        $this->assertInstanceOf(AuditLog::class, $log);
        $this->assertDatabaseHas('audit_logs', [
            'event_name'    => 'resource.created',
            'resource_type' => 'product',
            'resource_id'   => 42,
            'action'        => 'create',
        ]);
    }

    // ------------------------------------------------------------------
    // 4. Action derivation: created/updated/deleted/transition/other
    // ------------------------------------------------------------------

    public function test_action_derived_correctly_for_all_types(): void
    {
        $recorder = app(AuditRecorder::class);
        $base = ['resource_type' => 'item', 'resource_id' => 1];

        $recorder->write('resource.created', $base);
        $recorder->write('resource.updated', $base);
        $recorder->write('resource.deleted', $base);
        $recorder->write('order.paid',       $base);
        $recorder->write('settings.updated', $base);

        $this->assertDatabaseHas('audit_logs', ['event_name' => 'resource.created', 'action' => 'create']);
        $this->assertDatabaseHas('audit_logs', ['event_name' => 'resource.updated', 'action' => 'update']);
        $this->assertDatabaseHas('audit_logs', ['event_name' => 'resource.deleted', 'action' => 'delete']);
        $this->assertDatabaseHas('audit_logs', ['event_name' => 'order.paid',       'action' => 'transition']);
        $this->assertDatabaseHas('audit_logs', ['event_name' => 'settings.updated', 'action' => 'transition']);
    }

    // ------------------------------------------------------------------
    // 5. resource.created event → AuditLog row created automatically
    // ------------------------------------------------------------------

    public function test_resource_created_event_creates_audit_log_row(): void
    {
        EventBus::emit('resource.created', [
            'resource_type' => 'post',
            'resource_id'   => 99,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event_name'    => 'resource.created',
            'resource_type' => 'post',
            'action'        => 'create',
        ]);
    }

    // ------------------------------------------------------------------
    // 6. user.role_assigned → row created, action=transition
    // ------------------------------------------------------------------

    public function test_user_role_assigned_event_creates_transition_row(): void
    {
        // Directly use AuditRecorder to verify transition action for user.role_assigned.
        $recorder = app(AuditRecorder::class);
        $recorder->write('user.role_assigned', ['role' => 'editor']);

        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'user.role_assigned',
            'action'     => 'transition',
        ]);
    }

    // ------------------------------------------------------------------
    // 7. order.paid → row created
    // ------------------------------------------------------------------

    public function test_order_paid_event_creates_audit_log_row(): void
    {
        EventBus::emit('order.paid', [
            'order_id'      => 500,
            'resource_type' => 'order',
            'resource_id'   => 500,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event_name' => 'order.paid',
            'action'     => 'transition',
        ]);
    }

    // ------------------------------------------------------------------
    // 8. Listener exception does not propagate — EventBus::emit still works
    // ------------------------------------------------------------------

    public function test_listener_exception_does_not_propagate(): void
    {
        // Replace AuditRecorder in container with a throwing mock.
        $this->app->bind(AuditRecorder::class, function () {
            return new class extends AuditRecorder {
                public function write(string $eventName, array $payload, ?int $userId = null): AuditLog
                {
                    throw new \RuntimeException('Forced failure in test');
                }
            };
        });

        // Emit must complete without throwing.
        $this->expectNotToPerformAssertions();

        EventBus::emit('resource.created', [
            'resource_type' => 'test',
            'resource_id'   => 1,
        ]);
    }

    // ------------------------------------------------------------------
    // 9. GET /admin/audit-log — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_get_list_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/audit-log')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 10. GET /admin/audit-log — no permission → 403
    // ------------------------------------------------------------------

    public function test_get_list_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/admin/audit-log')->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 11. GET filter[resource_type] filters correctly
    // ------------------------------------------------------------------

    public function test_get_list_filter_by_resource_type(): void
    {
        AuditLog::create([
            'action'        => 'create',
            'resource_type' => 'product',
            'event_name'    => 'resource.created',
        ]);
        AuditLog::create([
            'action'        => 'create',
            'resource_type' => 'order',
            'event_name'    => 'resource.created',
        ]);

        $user = $this->makeUserWithPermissions(['audit_log:view']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/admin/audit-log?filter[resource_type]=product');

        $response->assertOk();
        $data = $response->json();

        $this->assertSame(1, $data['total']);
        $this->assertSame('product', $data['items'][0]['resource_type']);
    }

    // ------------------------------------------------------------------
    // 12. GET list shape is correct (items/page/per_page/total)
    // ------------------------------------------------------------------

    public function test_get_list_returns_correct_shape(): void
    {
        AuditLog::create([
            'action'        => 'update',
            'resource_type' => 'settings',
            'event_name'    => 'settings.updated',
        ]);

        $user = $this->makeUserWithPermissions(['audit_log:view']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/admin/audit-log');

        $response->assertOk();
        $data = $response->json();

        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertNotEmpty($data['items']);
    }

    // ------------------------------------------------------------------
    // 13. log-only: AuditRecorder write does not emit any domain events via EventBus
    // ------------------------------------------------------------------

    public function test_audit_log_operations_do_not_emit_domain_events(): void
    {
        // Fake only domain events (not Eloquent model lifecycle events).
        Event::fake([
            'resource.created', 'resource.updated', 'resource.deleted',
            'user.role_assigned', 'user.role_revoked', 'user.registered',
            'order.paid', 'order.shipped', 'order.completed',
            'booking.created', 'booking.confirmed',
            'invoice.issued', 'invoice.voided',
            'workflow.transitioned', 'settings.updated',
        ]);

        $recorder = app(AuditRecorder::class);
        $recorder->write('resource.created', ['resource_type' => 'widget', 'resource_id' => 10]);

        // AuditRecorder must not emit any domain events.
        Event::assertNotDispatched('resource.created');
        Event::assertNotDispatched('resource.updated');
        Event::assertNotDispatched('resource.deleted');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function makeUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'AuditLog Role', 'slug' => 'audit_role_'.uniqid()]);

        foreach ($permissions as $perm) {
            $role->permissions()->create(['permission_key' => $perm]);
        }

        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
