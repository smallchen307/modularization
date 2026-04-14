<?php

namespace Modules\Form\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Form\Models\Form;
use Modules\Form\Models\FormSubmission;
use Modules\Form\Module;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-form (FR-FORM-001..007 + Ch.7.5 + Ch.32.7).
 */
class FormModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-form', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-notification-email', $m->optionalDependencies());
        $this->assertContains('form.submitted', $m->emits());
        $this->assertContains('form.created', $m->emits());
        $this->assertContains('form.updated', $m->emits());
        $this->assertContains('form.deleted', $m->emits());
        $this->assertContains('forms:view', $m->permissions());
        $this->assertContains('forms:manage', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(6, $m->routes());
    }

    // ------------------------------------------------------------------
    // 2. POST /forms/{slug}/submit — public, valid data → 201
    // ------------------------------------------------------------------

    public function test_public_submit_valid_data_returns_201_and_emits_event(): void
    {
        Event::fake();
        $form = $this->makeActiveForm();

        $response = $this->postJson("/forms/{$form->slug}/submit", [
            'email'   => 'user@example.com',
            'message' => 'Hello world',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['submission_id', 'status']);
        $this->assertSame('received', $response->json('status'));

        Event::assertDispatched('form.submitted', function ($event, $payloads) use ($form) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['slug'] ?? null) === $form->slug
                && isset($payload['submission_id']);
        });
    }

    // ------------------------------------------------------------------
    // 3. POST /forms/{slug}/submit — form not found → 404
    // ------------------------------------------------------------------

    public function test_public_submit_nonexistent_form_returns_404(): void
    {
        $response = $this->postJson('/forms/does-not-exist/submit', ['email' => 'a@b.com']);

        $response->assertStatus(404);
    }

    // ------------------------------------------------------------------
    // 4. POST /forms/{slug}/submit — form is_active=false → 403
    // ------------------------------------------------------------------

    public function test_public_submit_inactive_form_returns_403(): void
    {
        $form = $this->makeActiveForm(['is_active' => false]);

        $response = $this->postJson("/forms/{$form->slug}/submit", [
            'email'   => 'user@example.com',
            'message' => 'Hello',
        ]);

        $response->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 5. POST /forms/{slug}/submit — missing required field → 422
    // ------------------------------------------------------------------

    public function test_public_submit_missing_required_field_returns_422(): void
    {
        $form = $this->makeActiveForm();

        // Omit 'message' which is required
        $response = $this->postJson("/forms/{$form->slug}/submit", [
            'email' => 'user@example.com',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertArrayHasKey('message', $response->json('errors'));
    }

    // ------------------------------------------------------------------
    // 6. POST /forms/{slug}/submit — email field with invalid value → 422
    // ------------------------------------------------------------------

    public function test_public_submit_invalid_email_type_returns_422(): void
    {
        $form = $this->makeActiveForm();

        $response = $this->postJson("/forms/{$form->slug}/submit", [
            'email'   => 'not-an-email',
            'message' => 'Hello',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
        $this->assertArrayHasKey('email', $response->json('errors'));
    }

    // ------------------------------------------------------------------
    // 7. POST submit persists submission with ip and user_agent
    // ------------------------------------------------------------------

    public function test_public_submit_persists_submission_with_metadata(): void
    {
        $form = $this->makeActiveForm();

        $this->withHeaders(['User-Agent' => 'TestBrowser/1.0'])
            ->postJson("/forms/{$form->slug}/submit", [
                'email'   => 'meta@test.com',
                'message' => 'Test message',
            ]);

        $submission = FormSubmission::where('form_id', $form->id)->first();

        $this->assertNotNull($submission);
        $this->assertNotNull($submission->ip);
        $this->assertSame('TestBrowser/1.0', $submission->user_agent);
        $this->assertNull($submission->submitted_by);
    }

    // ------------------------------------------------------------------
    // 8. Admin GET /admin/forms — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_admin_list_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/forms')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 9. Admin GET /admin/forms — authenticated but no permission → 403
    // ------------------------------------------------------------------

    public function test_admin_list_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/admin/forms')->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 10. Admin POST /admin/forms — create form + emit form.created
    // ------------------------------------------------------------------

    public function test_admin_create_form_emits_form_created(): void
    {
        Event::fake();
        $user = $this->makeUserWithFormsManage();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/forms', [
            'slug'   => 'contact-us',
            'name'   => 'Contact Us',
            'schema' => [
                ['name' => 'email', 'type' => 'email', 'required' => true],
                ['name' => 'message', 'type' => 'textarea', 'required' => true, 'max' => 2000],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertSame('contact-us', $response->json('item.slug'));

        Event::assertDispatched('form.created', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['slug'] ?? null) === 'contact-us';
        });
    }

    // ------------------------------------------------------------------
    // 11. Admin PUT /admin/forms/{slug} — dirty only emits form.updated
    // ------------------------------------------------------------------

    public function test_admin_update_form_dirty_emits_form_updated(): void
    {
        $form = $this->makeActiveForm(['slug' => 'upd-form', 'name' => 'Original']);

        Event::fake();
        $user = $this->makeUserWithFormsManage();
        Sanctum::actingAs($user);

        $this->putJson("/admin/forms/{$form->slug}", [
            'slug'   => 'upd-form',
            'name'   => 'Updated Name',
            'schema' => $form->schema,
        ]);

        Event::assertDispatched('form.updated', function ($event, $payloads) use ($form) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['slug'] ?? null) === $form->slug;
        });
    }

    public function test_admin_update_form_not_dirty_does_not_emit(): void
    {
        $form = $this->makeActiveForm(['slug' => 'no-dirty', 'name' => 'Same Name']);

        // Reload to get a clean cast state before Event::fake()
        $form = $form->fresh();

        Event::fake();
        $user = $this->makeUserWithFormsManage();
        Sanctum::actingAs($user);

        $this->putJson("/admin/forms/{$form->slug}", [
            'slug'   => 'no-dirty',
            'name'   => 'Same Name',
            'schema' => $form->schema,
        ]);

        Event::assertNotDispatched('form.updated');
    }

    // ------------------------------------------------------------------
    // 12. Admin DELETE /admin/forms/{slug} + emit form.deleted
    // ------------------------------------------------------------------

    public function test_admin_delete_form_emits_form_deleted(): void
    {
        Event::fake();
        $form = $this->makeActiveForm(['slug' => 'del-form']);

        $user = $this->makeUserWithFormsManage();
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/admin/forms/{$form->slug}");

        $response->assertOk();
        $response->assertJsonPath('deleted', true);

        Event::assertDispatched('form.deleted', function ($event, $payloads) use ($form) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['slug'] ?? null) === $form->slug;
        });
    }

    // ------------------------------------------------------------------
    // 13. Admin GET /admin/forms/{slug}/submissions — list shape
    // ------------------------------------------------------------------

    public function test_admin_submissions_list_has_correct_shape(): void
    {
        $form = $this->makeActiveForm(['slug' => 'sub-shape-form']);

        FormSubmission::create([
            'form_id'      => $form->id,
            'data'         => ['email' => 'a@b.com', 'message' => 'Hi'],
            'ip'           => '127.0.0.1',
            'user_agent'   => 'TestAgent',
            'submitted_by' => null,
            'submitted_at' => now(),
        ]);

        $user = $this->makeUserWithFormsView();
        Sanctum::actingAs($user);

        $response = $this->getJson("/admin/forms/{$form->slug}/submissions");

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertCount(1, $data['items']);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function makeActiveForm(array $overrides = []): Form
    {
        return Form::create(array_merge([
            'slug'      => 'test-form-'.uniqid(),
            'name'      => 'Test Form',
            'schema'    => [
                ['name' => 'email',   'type' => 'email',    'required' => true],
                ['name' => 'message', 'type' => 'textarea', 'required' => true, 'max' => 5000],
            ],
            'is_active' => true,
        ], $overrides));
    }

    private function makeUserWithFormsManage(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Forms Manager', 'slug' => 'forms_manager_'.uniqid()]);
        $role->permissions()->create(['permission_key' => 'forms:view']);
        $role->permissions()->create(['permission_key' => 'forms:manage']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }

    private function makeUserWithFormsView(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Forms Viewer', 'slug' => 'forms_viewer_'.uniqid()]);
        $role->permissions()->create(['permission_key' => 'forms:view']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
