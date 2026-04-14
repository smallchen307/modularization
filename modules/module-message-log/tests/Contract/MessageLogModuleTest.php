<?php

namespace Modules\MessageLog\Tests\Contract;

use App\Core\EventBus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Modules\Email\Models\EmailTemplate;
use Modules\MessageLog\Models\MessageLog;
use Modules\MessageLog\Module;
use Modules\Rbac\Models\Role;
use Modules\Settings\Services\SettingsStore;
use Tests\TestCase;

/**
 * Contract tests for module-message-log (FR-MSGLOG-001..007 + Ch.7.7 + Ch.32.9 + Ch.34.1.4).
 */
class MessageLogModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-message-log', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-notification-email', $m->optionalDependencies());
        $this->assertContains('module-notification-line', $m->optionalDependencies());
        $this->assertContains('message_log.retried', $m->emits());
        $this->assertArrayHasKey('email.sent', $m->listens());
        $this->assertArrayHasKey('email.failed', $m->listens());
        $this->assertArrayHasKey('line.sent', $m->listens());
        $this->assertArrayHasKey('line.failed', $m->listens());
        $this->assertContains('messages:view', $m->permissions());
        $this->assertContains('messages:retry', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(2, $m->routes());
        $this->assertCount(1, $m->navigation());
    }

    // ------------------------------------------------------------------
    // 2. email.sent event → MessageLog row written (channel=email, status=sent)
    // ------------------------------------------------------------------

    public function test_email_sent_event_creates_message_log_row(): void
    {
        Mail::fake();
        Event::fake(['message_log.retried']);

        EventBus::emit('email.sent', [
            'log_id'        => 1,
            'template_slug' => 'welcome',
            'to'            => 'user@example.com',
        ]);

        $this->assertDatabaseHas('message_logs', [
            'channel'      => 'email',
            'recipient'    => 'user@example.com',
            'template_key' => 'welcome',
            'status'       => 'sent',
        ]);
    }

    // ------------------------------------------------------------------
    // 3. email.failed event → status=failed + error_message recorded
    // ------------------------------------------------------------------

    public function test_email_failed_event_creates_failed_log(): void
    {
        Event::fake(['message_log.retried']);

        EventBus::emit('email.failed', [
            'log_id'        => 2,
            'template_slug' => 'welcome',
            'to'            => 'fail@example.com',
            'error'         => 'SMTP timeout',
        ]);

        $this->assertDatabaseHas('message_logs', [
            'channel'       => 'email',
            'recipient'     => 'fail@example.com',
            'status'        => 'failed',
            'error_message' => 'SMTP timeout',
        ]);
    }

    // ------------------------------------------------------------------
    // 4. line.sent event → channel=line, status=sent
    // ------------------------------------------------------------------

    public function test_line_sent_event_creates_message_log_row(): void
    {
        Event::fake(['message_log.retried']);

        EventBus::emit('line.sent', [
            'message_id'        => 10,
            'recipient_line_id' => 'Ue12345678',
        ]);

        $this->assertDatabaseHas('message_logs', [
            'channel'   => 'line',
            'recipient' => 'Ue12345678',
            'status'    => 'sent',
        ]);
    }

    // ------------------------------------------------------------------
    // 5. line.failed event → channel=line, status=failed
    // ------------------------------------------------------------------

    public function test_line_failed_event_creates_failed_log(): void
    {
        Event::fake(['message_log.retried']);

        EventBus::emit('line.failed', [
            'message_id'        => 11,
            'recipient_line_id' => 'Ue99999999',
            'http_status'       => 400,
            'error_code'        => 'upstream_bad_request',
        ]);

        $this->assertDatabaseHas('message_logs', [
            'channel'   => 'line',
            'recipient' => 'Ue99999999',
            'status'    => 'failed',
        ]);

        $row = MessageLog::where('recipient', 'Ue99999999')->first();
        $this->assertNotNull($row);
        $this->assertStringContainsString('400', $row->error_message);
    }

    // ------------------------------------------------------------------
    // 6. Listener exceptions do not propagate — logged, not thrown
    // ------------------------------------------------------------------

    public function test_listener_exception_is_swallowed(): void
    {
        // Emit with deliberately missing required fields;
        // listener should log a warning and not throw.
        $this->expectNotToPerformAssertions();

        Event::fake(['message_log.retried']);

        // Force a DB exception by emitting an event with null recipient
        // and relying on the listener's internal try/catch.
        EventBus::emit('email.sent', [
            'to' => null,
        ]);
        // No exception means the listener silently absorbed the failure.
    }

    // ------------------------------------------------------------------
    // 7. GET /admin/message-log — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_get_list_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/message-log')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 8. GET /admin/message-log — no permission → 403
    // ------------------------------------------------------------------

    public function test_get_list_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/admin/message-log')->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 9. GET /admin/message-log — list shape correct (ApiResponse::list)
    // ------------------------------------------------------------------

    public function test_get_list_returns_correct_shape(): void
    {
        MessageLog::create([
            'channel'   => 'email',
            'recipient' => 'shape@example.com',
            'status'    => 'sent',
            'sent_at'   => now(),
        ]);

        $user = $this->makeUserWithPermissions(['messages:view']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/admin/message-log');

        $response->assertOk();
        $data = $response->json();

        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertCount(1, $data['items']);
    }

    // ------------------------------------------------------------------
    // 10. GET /admin/message-log?filter[channel]=email — filter works
    // ------------------------------------------------------------------

    public function test_get_list_filter_by_channel(): void
    {
        MessageLog::create(['channel' => 'email', 'recipient' => 'email@example.com', 'status' => 'sent']);
        MessageLog::create(['channel' => 'line',  'recipient' => 'Ue00000001',          'status' => 'sent']);

        $user = $this->makeUserWithPermissions(['messages:view']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/admin/message-log?filter[channel]=email');

        $response->assertOk();
        $data = $response->json();

        $this->assertSame(1, $data['total']);
        $this->assertSame('email', $data['items'][0]['channel']);
    }

    // ------------------------------------------------------------------
    // 11. POST /admin/message-log/{id}/retry — no permission → 403
    // ------------------------------------------------------------------

    public function test_retry_without_permission_returns_403(): void
    {
        $log = MessageLog::create([
            'channel'   => 'email',
            'recipient' => 'retry@example.com',
            'status'    => 'failed',
        ]);

        $user = $this->makeUserWithPermissions(['messages:view']); // view only, no retry
        Sanctum::actingAs($user);

        $this->postJson("/admin/message-log/{$log->id}/retry")->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 12. POST /admin/message-log/{id}/retry — success: retry_count++ + emit message_log.retried
    // ------------------------------------------------------------------

    public function test_retry_success_increments_retry_count_and_emits_event(): void
    {
        Mail::fake();
        Event::fake(['message_log.retried', 'email.sent', 'email.failed']);

        // Set up LINE token so LineDispatcher does not throw when optional module is present.
        if (class_exists(\Modules\Settings\Services\SettingsStore::class)) {
            app(SettingsStore::class)->set('line_channel_access_token', 'test_token', 'string');
        }

        // Create a LINE log so retry exercises the line path without needing HTTP
        Http::fake(['api.line.me/*' => Http::response([], 200)]);

        $log = MessageLog::create([
            'channel'      => 'line',
            'recipient'    => 'Ue77777777',
            'body_preview' => 'Hello retry',
            'status'       => 'failed',
            'retry_count'  => 0,
        ]);

        $user = $this->makeUserWithPermissions(['messages:retry']);
        Sanctum::actingAs($user);

        $response = $this->postJson("/admin/message-log/{$log->id}/retry");

        $response->assertOk();

        $log->refresh();
        $this->assertGreaterThanOrEqual(1, $log->retry_count);
        $this->assertSame('retried', $log->status);

        Event::assertDispatched('message_log.retried', function ($event, $payloads) use ($log) {
            return ($payloads[0]->payload['log_id'] ?? null) === $log->id;
        });
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function makeUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'MsgLog Role', 'slug' => 'msglog_role_'.uniqid()]);

        foreach ($permissions as $perm) {
            $role->permissions()->create(['permission_key' => $perm]);
        }

        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
