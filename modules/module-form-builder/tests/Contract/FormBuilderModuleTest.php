<?php

namespace Modules\FormBuilder\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\FormBuilder\Models\FormDefinition;
use Modules\FormBuilder\Module;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-form-builder (FR-FORMBLD-001..008 + Ch.7.10 + Ch.32.12).
 */
class FormBuilderModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-form-builder', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-form', $m->optionalDependencies());
        $this->assertContains('form_builder.created', $m->emits());
        $this->assertContains('form_builder.updated', $m->emits());
        $this->assertContains('form_builder.deleted', $m->emits());
        $this->assertContains('form_builder:view', $m->permissions());
        $this->assertContains('form_builder:manage', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(7, $m->routes());
    }

    // ------------------------------------------------------------------
    // 2. Public GET /api/form-definitions/{form_key} returns schema + fields
    // ------------------------------------------------------------------

    public function test_public_show_active_form_returns_schema_with_fields(): void
    {
        $def = $this->makeFormDefinition(['form_key' => 'contact-form']);

        $response = $this->getJson('/api/form-definitions/contact-form');

        $response->assertOk();
        $response->assertJsonPath('item.form_key', 'contact-form');
        $this->assertNotEmpty($response->json('item.fields'));
    }

    // ------------------------------------------------------------------
    // 3. Public GET non-existent form_key returns 404
    // ------------------------------------------------------------------

    public function test_public_show_nonexistent_form_key_returns_404(): void
    {
        $response = $this->getJson('/api/form-definitions/does-not-exist');

        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    // ------------------------------------------------------------------
    // 4. Admin GET unauthenticated returns 401
    // ------------------------------------------------------------------

    public function test_admin_list_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/form-definitions')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 5. Admin GET without form_builder:manage returns 403
    // ------------------------------------------------------------------

    public function test_admin_list_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/admin/form-definitions')->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 6. Admin POST create + fields emits form_builder.created
    // ------------------------------------------------------------------

    public function test_admin_create_form_definition_emits_form_builder_created(): void
    {
        Event::fake();
        $user = $this->makeUserWithManage();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/form-definitions', [
            'form_key'    => 'lead-intake',
            'name'        => 'Lead Intake Form',
            'is_active'   => true,
            'fields'      => [
                ['field_key' => 'full_name',  'label' => 'Full Name',  'type' => 'text',  'is_required' => true],
                ['field_key' => 'email',      'label' => 'Email',      'type' => 'email', 'is_required' => true],
            ],
        ]);

        $response->assertOk();
        $this->assertSame('lead-intake', $response->json('item.form_key'));
        $this->assertCount(2, $response->json('item.fields'));

        Event::assertDispatched('form_builder.created', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['form_key'] ?? null) === 'lead-intake';
        });
    }

    // ------------------------------------------------------------------
    // 7. Admin POST missing fields returns 422
    // ------------------------------------------------------------------

    public function test_admin_create_missing_fields_returns_422(): void
    {
        $user = $this->makeUserWithManage();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/form-definitions', [
            'form_key' => 'no-fields-form',
            'name'     => 'Form Without Fields',
            // 'fields' intentionally omitted
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    // ------------------------------------------------------------------
    // 8. Admin POST duplicate form_key returns 422
    // ------------------------------------------------------------------

    public function test_admin_create_duplicate_form_key_returns_422(): void
    {
        $this->makeFormDefinition(['form_key' => 'duplicate-key']);

        $user = $this->makeUserWithManage();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/form-definitions', [
            'form_key' => 'duplicate-key',
            'name'     => 'Duplicate',
            'fields'   => [
                ['field_key' => 'name', 'label' => 'Name', 'type' => 'text'],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    // ------------------------------------------------------------------
    // 9. Admin PUT update — adds new field
    // ------------------------------------------------------------------

    public function test_admin_update_form_definition_adds_new_field(): void
    {
        $def = $this->makeFormDefinition(['form_key' => 'update-test']);

        $user = $this->makeUserWithManage();
        Sanctum::actingAs($user);

        $response = $this->putJson("/admin/form-definitions/{$def->id}", [
            'form_key' => 'update-test',
            'name'     => $def->name,
            'fields'   => [
                ['field_key' => 'email',   'label' => 'Email',   'type' => 'email'],
                ['field_key' => 'message', 'label' => 'Message', 'type' => 'textarea'],
            ],
        ]);

        $response->assertOk();
        $this->assertCount(2, $response->json('item.fields'));
    }

    // ------------------------------------------------------------------
    // 10. Admin PUT change name (dirty) emits form_builder.updated
    // ------------------------------------------------------------------

    public function test_admin_update_dirty_name_emits_form_builder_updated(): void
    {
        $def = $this->makeFormDefinition(['form_key' => 'dirty-test', 'name' => 'Original Name']);

        Event::fake();
        $user = $this->makeUserWithManage();
        Sanctum::actingAs($user);

        $this->putJson("/admin/form-definitions/{$def->id}", [
            'form_key' => 'dirty-test',
            'name'     => 'Updated Name',
            'fields'   => [
                ['field_key' => 'email', 'label' => 'Email', 'type' => 'email'],
            ],
        ]);

        Event::assertDispatched('form_builder.updated', function ($event, $payloads) use ($def) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['form_definition_id'] ?? null) === $def->id;
        });
    }

    // ------------------------------------------------------------------
    // 11. Admin DELETE emits form_builder.deleted
    // ------------------------------------------------------------------

    public function test_admin_delete_emits_form_builder_deleted(): void
    {
        Event::fake();
        $def = $this->makeFormDefinition(['form_key' => 'to-delete']);

        $user = $this->makeUserWithManage();
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/admin/form-definitions/{$def->id}");

        $response->assertOk();
        $response->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('form_definitions', ['id' => $def->id]);

        Event::assertDispatched('form_builder.deleted', function ($event, $payloads) use ($def) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['form_key'] ?? null) === 'to-delete';
        });
    }

    // ------------------------------------------------------------------
    // 12. form_key regex rejects invalid formats
    // ------------------------------------------------------------------

    public function test_form_key_invalid_format_returns_422(): void
    {
        $user = $this->makeUserWithManage();
        Sanctum::actingAs($user);

        // Starts with uppercase
        $response = $this->postJson('/admin/form-definitions', [
            'form_key' => 'Invalid-Key',
            'name'     => 'Bad Key',
            'fields'   => [
                ['field_key' => 'name', 'label' => 'Name', 'type' => 'text'],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function makeFormDefinition(array $overrides = []): FormDefinition
    {
        $def = FormDefinition::create(array_merge([
            'form_key'  => 'test-form-'.uniqid(),
            'name'      => 'Test Form',
            'is_active' => true,
        ], $overrides));

        $def->fields()->create([
            'field_key'  => 'email',
            'label'      => 'Email',
            'type'       => 'email',
            'is_required' => true,
            'sort'        => 0,
        ]);

        return $def->fresh(['fields']);
    }

    private function makeUserWithManage(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Form Builder Manager', 'slug' => 'fb_manager_'.uniqid()]);
        $role->permissions()->create(['permission_key' => 'form_builder:view']);
        $role->permissions()->create(['permission_key' => 'form_builder:manage']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
