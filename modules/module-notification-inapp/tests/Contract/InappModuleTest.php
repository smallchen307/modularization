<?php

namespace Modules\Inapp\Tests\Contract;

use App\Core\EventBus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Inapp\Models\Notification;
use Modules\Inapp\Module;
use Modules\Inapp\Services\InappDispatcher;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-notification-inapp (FR-INAPP-* + Ch.7.23 + Ch.32.25).
 */
class InappModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-notification-inapp', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-form', $m->optionalDependencies());
        $this->assertContains('notification_inapp.sent', $m->emits());
        $this->assertArrayHasKey('form.submitted', $m->listens());
        $this->assertArrayHasKey('resource.created', $m->listens());
        $this->assertContains('notifications:send', $m->permissions());
        $this->assertEmpty($m->conflicts());
        $this->assertFalse($m->isLogOnly());
        $this->assertNotEmpty($m->migrations());
    }

    // ------------------------------------------------------------------
    // 2. InappDispatcher::sendToUser — writes Notification row + emits event
    // ------------------------------------------------------------------

    public function test_send_to_user_creates_notification_and_emits_event(): void
    {
        Event::fake();

        $user       = User::factory()->create();
        $dispatcher = app(InappDispatcher::class);

        $notification = $dispatcher->sendToUser(
            userId: $user->id,
            title:  'Test Notification',
            body:   'Test body content',
            type:   'info',
        );

        $this->assertInstanceOf(Notification::class, $notification);
        $this->assertSame($user->id, $notification->user_id);
        $this->assertSame('Test Notification', $notification->title);
        $this->assertSame('info', $notification->type);
        $this->assertNull($notification->read_at);

        $this->assertDatabaseHas('inapp_notifications', [
            'user_id' => $user->id,
            'title'   => 'Test Notification',
            'type'    => 'info',
        ]);

        Event::assertDispatched('notification_inapp.sent', function ($event, $payloads) use ($notification) {
            $payload = $payloads[0]->payload;
            return $payload['notification_id'] === $notification->id
                && $payload['user_id'] === $notification->user_id
                && $payload['title'] === 'Test Notification';
        });
    }

    // ------------------------------------------------------------------
    // 3. GET /api/notifications — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_get_notifications_unauthenticated_returns_401(): void
    {
        $this->getJson('/api/notifications')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 4. GET /api/notifications — returns only own notifications
    // ------------------------------------------------------------------

    public function test_get_notifications_returns_only_own(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Notification::create(['user_id' => $user1->id, 'title' => 'For User1', 'type' => 'general']);
        Notification::create(['user_id' => $user2->id, 'title' => 'For User2', 'type' => 'general']);

        Sanctum::actingAs($user1);

        $response = $this->getJson('/api/notifications');

        $response->assertOk();
        $items = $response->json('items');

        $this->assertCount(1, $items);
        $this->assertSame('For User1', $items[0]['title']);
    }

    // ------------------------------------------------------------------
    // 5. GET /api/notifications?filter[unread]=1 — filters unread only
    // ------------------------------------------------------------------

    public function test_get_notifications_filter_unread(): void
    {
        $user = User::factory()->create();

        Notification::create(['user_id' => $user->id, 'title' => 'Read',   'type' => 'general', 'read_at' => now()]);
        Notification::create(['user_id' => $user->id, 'title' => 'Unread', 'type' => 'general']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/notifications?filter[unread]=1');

        $response->assertOk();
        $items = $response->json('items');

        $this->assertCount(1, $items);
        $this->assertSame('Unread', $items[0]['title']);
    }

    // ------------------------------------------------------------------
    // 6. PUT /api/notifications/{id}/read — marks notification as read
    // ------------------------------------------------------------------

    public function test_mark_as_read_sets_read_at(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $notification = Notification::create([
            'user_id' => $user->id,
            'title'   => 'Mark Me',
            'type'    => 'general',
        ]);

        $response = $this->putJson("/api/notifications/{$notification->id}/read");

        $response->assertOk();
        $this->assertNotNull($response->json('item.read_at'));

        $this->assertDatabaseMissing('inapp_notifications', [
            'id'      => $notification->id,
            'read_at' => null,
        ]);
    }

    // ------------------------------------------------------------------
    // 7. PUT /api/notifications/{id}/read — another user's notification → 403
    // ------------------------------------------------------------------

    public function test_mark_as_read_other_user_notification_returns_403(): void
    {
        $owner  = User::factory()->create();
        $other  = User::factory()->create();

        $notification = Notification::create([
            'user_id' => $owner->id,
            'title'   => 'Owner Only',
            'type'    => 'general',
        ]);

        Sanctum::actingAs($other);

        $this->putJson("/api/notifications/{$notification->id}/read")
            ->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 8. PUT /api/notifications/read-all — marks all as read
    // ------------------------------------------------------------------

    public function test_read_all_marks_all_unread_for_user(): void
    {
        $user = User::factory()->create();

        Notification::create(['user_id' => $user->id, 'title' => 'N1', 'type' => 'general']);
        Notification::create(['user_id' => $user->id, 'title' => 'N2', 'type' => 'general']);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/notifications/read-all');

        $response->assertOk();
        $this->assertSame(2, $response->json('updated'));

        $unread = Notification::where('user_id', $user->id)->whereNull('read_at')->count();
        $this->assertSame(0, $unread);
    }

    // ------------------------------------------------------------------
    // 9. GET /api/notifications/unread-count
    // ------------------------------------------------------------------

    public function test_unread_count_returns_correct_number(): void
    {
        $user = User::factory()->create();

        Notification::create(['user_id' => $user->id, 'title' => 'U1', 'type' => 'general']);
        Notification::create(['user_id' => $user->id, 'title' => 'U2', 'type' => 'general']);
        Notification::create(['user_id' => $user->id, 'title' => 'R1', 'type' => 'general', 'read_at' => now()]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/notifications/unread-count');

        $response->assertOk();
        $this->assertSame(2, $response->json('count'));
    }

    // ------------------------------------------------------------------
    // 10. POST /admin/notifications — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_admin_send_unauthenticated_returns_401(): void
    {
        $this->postJson('/admin/notifications', [
            'user_id' => 1,
            'title'   => 'Test',
        ])->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 11. POST /admin/notifications — no permission → 403
    // ------------------------------------------------------------------

    public function test_admin_send_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/admin/notifications', [
            'user_id' => $user->id,
            'title'   => 'Test',
        ])->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 12. POST /admin/notifications — success → 201 + Notification persisted
    // ------------------------------------------------------------------

    public function test_admin_send_success_creates_notification(): void
    {
        Event::fake();

        $target = User::factory()->create();
        $admin  = $this->makeUserWithPermissions(['notifications:send']);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/admin/notifications', [
            'user_id' => $target->id,
            'title'   => 'Admin Notice',
            'body'    => 'This is a system message.',
            'type'    => 'info',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('item.title', 'Admin Notice');
        $response->assertJsonPath('item.user_id', $target->id);

        $this->assertDatabaseHas('inapp_notifications', [
            'user_id' => $target->id,
            'title'   => 'Admin Notice',
        ]);

        Event::assertDispatched('notification_inapp.sent');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function makeUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Inapp Role', 'slug' => 'inapp_role_'.uniqid()]);

        foreach ($permissions as $perm) {
            $role->permissions()->create(['permission_key' => $perm]);
        }

        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
