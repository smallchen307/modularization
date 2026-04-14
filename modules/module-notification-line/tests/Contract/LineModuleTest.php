<?php

namespace Modules\Line\Tests\Contract;

use App\Core\DomainException;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Modules\Line\Models\LineMessage;
use Modules\Line\Module;
use Modules\Line\Services\LineDispatcher;
use Modules\Rbac\Models\Role;
use Modules\Settings\Services\SettingsStore;
use Tests\TestCase;

/**
 * Contract tests for module-notification-line (FR-LINE-* + Ch.7.8 + Ch.32.10).
 */
class LineModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SettingsStore::class)->set('line_channel_access_token', 'test_token_123', 'string');
    }

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-notification-line', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-settings', $m->dependencies());
        $this->assertContains('module-form', $m->optionalDependencies());
        $this->assertContains('line.sent', $m->emits());
        $this->assertContains('line.failed', $m->emits());
        $this->assertEmpty($m->listens());
        $this->assertContains('line:view', $m->permissions());
        $this->assertContains('line:send', $m->permissions());
        $this->assertContains('line:manage', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(2, $m->routes());
        $this->assertCount(1, $m->navigation());
    }

    // ------------------------------------------------------------------
    // 2. Token not configured → DomainException 422
    // ------------------------------------------------------------------

    public function test_send_push_without_token_throws_domain_exception(): void
    {
        // Overwrite the token with null to simulate missing config
        app(SettingsStore::class)->set('line_channel_access_token', '', 'string');

        $dispatcher = app(LineDispatcher::class);

        try {
            $dispatcher->sendPush('Ue12345678', 'Hello');
            $this->fail('Expected DomainException was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(422, $e->httpStatus);
            $this->assertStringContainsString('LINE channel access token not configured', $e->getMessage());
        }
    }

    // ------------------------------------------------------------------
    // 3. sendPush success → status=sent + event line.sent + HTTP posted
    // ------------------------------------------------------------------

    public function test_send_push_success_writes_sent_record_and_emits_event(): void
    {
        Http::fake([
            'api.line.me/*' => Http::response([], 200),
        ]);
        Event::fake();

        $dispatcher = app(LineDispatcher::class);

        $record = $dispatcher->sendPush('Ue12345678', 'Hello LINE');

        $this->assertInstanceOf(LineMessage::class, $record);
        $this->assertSame('sent', $record->status);
        $this->assertNotNull($record->sent_at);

        $this->assertDatabaseHas('line_messages', [
            'recipient_line_id' => 'Ue12345678',
            'status'            => 'sent',
        ]);

        Event::assertDispatched('line.sent', function ($event, $payloads) use ($record) {
            return ($payloads[0]->payload['message_id'] ?? null) === $record->id;
        });

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.line.me/v2/bot/message/push'
                && $request->method() === 'POST';
        });
    }

    // ------------------------------------------------------------------
    // 4. sendPush HTTP 400 → status=failed + event line.failed
    // ------------------------------------------------------------------

    public function test_send_push_http_400_writes_failed_record_and_emits_event(): void
    {
        Http::fake([
            'api.line.me/*' => Http::response(['message' => 'The property to is invalid'], 400),
        ]);
        Event::fake();

        $dispatcher = app(LineDispatcher::class);

        $record = $dispatcher->sendPush('invalid-id', 'Hello');

        $this->assertSame('failed', $record->status);
        $this->assertSame(400, $record->http_status);
        $this->assertNotNull($record->error_message);

        Event::assertDispatched('line.failed', function ($event, $payloads) use ($record) {
            return ($payloads[0]->payload['message_id'] ?? null) === $record->id;
        });
    }

    // ------------------------------------------------------------------
    // 5. sendPush exception → status=failed
    // ------------------------------------------------------------------

    public function test_send_push_exception_writes_failed_record(): void
    {
        // Fake with a sequence that throws a connection exception
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Connection timeout');
        });
        Event::fake();

        $dispatcher = app(LineDispatcher::class);

        $record = $dispatcher->sendPush('Ue12345678', 'Hello');

        $this->assertSame('failed', $record->status);
        $this->assertNotNull($record->error_message);
    }

    // ------------------------------------------------------------------
    // 6. Empty lineId → DomainException 422
    // ------------------------------------------------------------------

    public function test_send_push_empty_line_id_throws_validation_exception(): void
    {
        $dispatcher = app(LineDispatcher::class);

        try {
            $dispatcher->sendPush('', 'Hello');
            $this->fail('Expected DomainException was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(422, $e->httpStatus);
        }
    }

    // ------------------------------------------------------------------
    // 7. Message > 5000 chars → DomainException 422
    // ------------------------------------------------------------------

    public function test_send_push_message_too_long_throws_validation_exception(): void
    {
        $dispatcher = app(LineDispatcher::class);

        try {
            $dispatcher->sendPush('Ue12345678', str_repeat('a', 5001));
            $this->fail('Expected DomainException was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(422, $e->httpStatus);
            $this->assertStringContainsString('5000', $e->getMessage());
        }
    }

    // ------------------------------------------------------------------
    // 8. lineId with CRLF → DomainException 422
    // ------------------------------------------------------------------

    public function test_send_push_crlf_in_line_id_throws_validation_exception(): void
    {
        $dispatcher = app(LineDispatcher::class);

        try {
            $dispatcher->sendPush("Ue12345678\r\ninjected", 'Hello');
            $this->fail('Expected DomainException was not thrown');
        } catch (DomainException $e) {
            $this->assertSame(422, $e->httpStatus);
            $this->assertStringContainsString('CRLF', $e->getMessage());
        }
    }

    // ------------------------------------------------------------------
    // 9. POST /admin/line/test — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_line_test_unauthenticated_returns_401(): void
    {
        $this->postJson('/admin/line/test', [
            'recipient_line_id' => 'Ue12345678',
            'message'           => 'Hello',
        ])->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 10. POST /admin/line/test — missing line:send permission → 403
    // ------------------------------------------------------------------

    public function test_line_test_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/admin/line/test', [
            'recipient_line_id' => 'Ue12345678',
            'message'           => 'Hello',
        ])->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 11. POST /admin/line/test — success + LineMessage written
    // ------------------------------------------------------------------

    public function test_line_test_success_returns_message_record(): void
    {
        Http::fake([
            'api.line.me/*' => Http::response([], 200),
        ]);

        $user = $this->makeUserWithPermissions(['line:send']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/line/test', [
            'recipient_line_id' => 'Ue12345678',
            'message'           => 'Test LINE message',
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['message' => ['id', 'status', 'recipient_line_id']]);
        $this->assertSame('sent', $response->json('message.status'));

        $this->assertDatabaseHas('line_messages', [
            'recipient_line_id' => 'Ue12345678',
            'status'            => 'sent',
        ]);
    }

    // ------------------------------------------------------------------
    // 12. GET /admin/line/messages — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_line_messages_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/line/messages')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 13. GET /admin/line/messages — list shape correct
    // ------------------------------------------------------------------

    public function test_line_messages_list_has_correct_shape(): void
    {
        LineMessage::create([
            'recipient_line_id' => 'Ue99999999',
            'message'           => 'Sample',
            'status'            => 'sent',
            'attempted_at'      => now(),
            'sent_at'           => now(),
        ]);

        $user = $this->makeUserWithPermissions(['line:view']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/admin/line/messages');

        $response->assertOk();
        $data = $response->json();

        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertCount(1, $data['items']);
        $this->assertSame('Ue99999999', $data['items'][0]['recipient_line_id']);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function makeUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'LINE Role', 'slug' => 'line_role_'.uniqid()]);

        foreach ($permissions as $perm) {
            $role->permissions()->create(['permission_key' => $perm]);
        }

        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
