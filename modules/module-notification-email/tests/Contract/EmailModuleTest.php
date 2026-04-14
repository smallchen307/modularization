<?php

namespace Modules\Email\Tests\Contract;

use App\Core\EventBus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Modules\Email\Models\EmailLog;
use Modules\Email\Models\EmailTemplate;
use Modules\Email\Module;
use Modules\Email\Services\EmailDispatcher;
use Modules\Email\Services\TemplateRenderer;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-notification-email (FR-EMAIL-* + Ch.7.6 + Ch.32.8).
 */
class EmailModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-notification-email', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-form', $m->optionalDependencies());
        $this->assertContains('email.sent', $m->emits());
        $this->assertContains('email.failed', $m->emits());
        $this->assertArrayHasKey('user.registered', $m->listens());
        $this->assertArrayHasKey('user.password_reset', $m->listens());
        $this->assertArrayHasKey('form.submitted', $m->listens());
        $this->assertContains('email:view', $m->permissions());
        $this->assertContains('email:send', $m->permissions());
        $this->assertContains('email:manage', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(7, $m->routes());
        $this->assertCount(2, $m->navigation());
    }

    // ------------------------------------------------------------------
    // 2. TemplateRenderer replaces {{name}} with value
    // ------------------------------------------------------------------

    public function test_template_renderer_replaces_variable(): void
    {
        $renderer = new TemplateRenderer;

        $result = $renderer->render('Hello {{name}}!', ['name' => 'Alice']);

        $this->assertSame('Hello Alice!', $result);
    }

    // ------------------------------------------------------------------
    // 3. TemplateRenderer leaves placeholder when variable is missing
    // ------------------------------------------------------------------

    public function test_template_renderer_preserves_missing_variable(): void
    {
        $renderer = new TemplateRenderer;

        $result = $renderer->render('Hello {{name}}!', []);

        $this->assertSame('Hello {{name}}!', $result);
    }

    // ------------------------------------------------------------------
    // 4. TemplateRenderer escapes HTML in variable values
    // ------------------------------------------------------------------

    public function test_template_renderer_escapes_html_in_vars(): void
    {
        $renderer = new TemplateRenderer;

        $result = $renderer->render('{{xss}}', ['xss' => '<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>', $result);
        $this->assertStringContainsString('&lt;script&gt;', $result);
    }

    // ------------------------------------------------------------------
    // 5. EmailDispatcher::sendByTemplate — missing template → DomainException
    // ------------------------------------------------------------------

    public function test_send_by_template_with_missing_slug_throws_domain_exception(): void
    {
        Mail::fake();

        $dispatcher = app(EmailDispatcher::class);

        $this->expectException(\App\Core\DomainException::class);
        $this->expectExceptionMessage('not found');

        $dispatcher->sendByTemplate('nonexistent-slug', 'to@example.com', []);
    }

    // ------------------------------------------------------------------
    // 6. EmailDispatcher::sendByTemplate success — log written, event emitted, mail sent
    // ------------------------------------------------------------------

    public function test_send_by_template_success_writes_log_and_emits_event(): void
    {
        Mail::fake();
        Event::fake();

        $template = $this->makeTemplate('test-tpl', 'Test Subject', '<p>Hello {{name}}</p>');

        $dispatcher = app(EmailDispatcher::class);

        $log = $dispatcher->sendByTemplate('test-tpl', 'recv@example.com', ['name' => 'Bob']);

        $this->assertInstanceOf(EmailLog::class, $log);
        $this->assertSame('sent', $log->status);
        $this->assertNotNull($log->sent_at);

        $this->assertDatabaseHas('email_logs', [
            'template_slug' => 'test-tpl',
            'to'            => 'recv@example.com',
            'status'        => 'sent',
        ]);

        Event::assertDispatched('email.sent', function ($event, $payloads) use ($log) {
            return ($payloads[0]->payload['log_id'] ?? null) === $log->id;
        });

        Mail::assertSent(\Modules\Email\Mail\HtmlMailable::class);
    }

    // ------------------------------------------------------------------
    // 7. UserRegisteredListener sends welcome email when event fires
    // ------------------------------------------------------------------

    public function test_user_registered_listener_sends_welcome_email(): void
    {
        Mail::fake();
        Event::fake(['email.sent', 'email.failed']);

        $this->makeTemplate('welcome', 'Welcome {{email}}!', '<p>Hi {{email}}</p>');

        EventBus::emit('user.registered', [
            'user_id' => 42,
            'email'   => 'newuser@example.com',
        ]);

        $this->assertDatabaseHas('email_logs', [
            'template_slug' => 'welcome',
            'to'            => 'newuser@example.com',
            'status'        => 'sent',
        ]);
    }

    // ------------------------------------------------------------------
    // 8. FormSubmittedListener sends one email per notify_emails entry
    // ------------------------------------------------------------------

    public function test_form_submitted_listener_sends_per_notify_email(): void
    {
        Mail::fake();
        Event::fake(['email.sent', 'email.failed']);

        $this->makeTemplate('form_submitted', 'New submission: {{form_slug}}', '<p>Submitted</p>');

        // Listener fetches notify_emails from the Form record (per Codex
        // review hardening) instead of trusting the event payload.
        $form = \Modules\Form\Models\Form::create([
            'slug' => 'contact',
            'name' => 'Contact',
            'schema' => [['name' => 'email', 'type' => 'email']],
            'notify_emails' => ['admin1@example.com', 'admin2@example.com'],
            'is_active' => true,
        ]);

        EventBus::emit('form.submitted', [
            'form_id' => $form->id,
            'slug' => $form->slug,
            'submission_id' => 99,
        ]);

        $this->assertDatabaseHas('email_logs', [
            'template_slug' => 'form_submitted',
            'to'            => 'admin1@example.com',
            'status'        => 'sent',
        ]);

        $this->assertDatabaseHas('email_logs', [
            'template_slug' => 'form_submitted',
            'to'            => 'admin2@example.com',
            'status'        => 'sent',
        ]);
    }

    // ------------------------------------------------------------------
    // 9. POST /admin/email/test — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_email_test_unauthenticated_returns_401(): void
    {
        $this->postJson('/admin/email/test', [
            'to' => 'test@example.com',
        ])->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 10. POST /admin/email/test — missing email:send permission → 403
    // ------------------------------------------------------------------

    public function test_email_test_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/admin/email/test', [
            'to' => 'test@example.com',
        ])->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 11. POST /admin/email/test — success + EmailLog written
    // ------------------------------------------------------------------

    public function test_email_test_success_returns_log(): void
    {
        Mail::fake();

        $this->makeTemplate('welcome', 'Welcome {{email}}!', '<p>Hi</p>');

        $user = $this->makeUserWithPermissions(['email:send']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/email/test', [
            'to'            => 'tester@example.com',
            'template_slug' => 'welcome',
            'vars'          => ['email' => 'tester@example.com'],
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['log' => ['id', 'status', 'to']]);
        $this->assertSame('sent', $response->json('log.status'));

        $this->assertDatabaseHas('email_logs', [
            'to'     => 'tester@example.com',
            'status' => 'sent',
        ]);
    }

    // ------------------------------------------------------------------
    // 12. GET /admin/email/templates — list shape
    // ------------------------------------------------------------------

    public function test_admin_templates_list_has_correct_shape(): void
    {
        $this->makeTemplate('list-tpl', 'List Subject', '<p>Body</p>');

        $user = $this->makeUserWithPermissions(['email:manage']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/admin/email/templates');

        $response->assertOk();
        $data = $response->json();

        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertCount(1, $data['items']);
        $this->assertSame('list-tpl', $data['items'][0]['slug']);
    }

    // ------------------------------------------------------------------
    // 13. POST /admin/email/templates — create + persisted
    // ------------------------------------------------------------------

    public function test_admin_create_template_persists(): void
    {
        $user = $this->makeUserWithPermissions(['email:manage']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/email/templates', [
            'slug'      => 'new-tpl',
            'name'      => 'New Template',
            'subject'   => 'Hi {{name}}',
            'body_html' => '<p>Hello {{name}}</p>',
            'variables' => ['name'],
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('item.slug', 'new-tpl');

        $this->assertDatabaseHas('email_templates', ['slug' => 'new-tpl']);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function makeTemplate(string $slug, string $subject, string $body): EmailTemplate
    {
        return EmailTemplate::create([
            'slug'      => $slug,
            'name'      => 'Template: '.$slug,
            'subject'   => $subject,
            'body_html' => $body,
            'variables' => null,
            'is_active' => true,
        ]);
    }

    private function makeUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Email Role', 'slug' => 'email_role_'.uniqid()]);

        foreach ($permissions as $perm) {
            $role->permissions()->create(['permission_key' => $perm]);
        }

        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
