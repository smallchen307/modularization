<?php

namespace Modules\Workflow\Tests\Contract;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Modules\Crud\ResourceManifest;
use Modules\Crud\ResourceRegistry;
use Modules\Crud\Tests\Support\Customer;
use Modules\Rbac\Models\Role;
use Modules\Workflow\Actions\TransitionResource;
use Modules\Workflow\Module;
use Modules\Workflow\WorkflowRegistry;
use Tests\TestCase;

class WorkflowModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        WorkflowRegistry::flush();
        ResourceRegistry::flush();

        if (!Schema::hasTable('customers')) Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        ResourceRegistry::register(new ResourceManifest(
            resourceKey: 'customers',
            label: 'Customers',
            modelClass: Customer::class,
            fields: ['name' => ['type' => 'string', 'fillable' => true], 'status' => ['type' => 'string', 'fillable' => true]],
        ));

        WorkflowRegistry::register('customers', [
            'state_field' => 'status',
            'initial_state' => 'draft',
            'transitions' => [
                ['from' => 'draft', 'to' => 'review', 'label' => '送審'],
                ['from' => 'review', 'to' => 'published', 'label' => '發布', 'permission' => 'customers:publish', 'requires_comment' => true],
                ['from' => 'published', 'to' => 'archived', 'label' => '封存', 'requires_confirm' => true],
                ['from' => ['review', 'published'], 'to' => 'draft', 'label' => '退回'],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        WorkflowRegistry::flush();
        ResourceRegistry::flush();
        parent::tearDown();
    }

    public function test_module_manifest(): void
    {
        $m = new Module;
        $this->assertSame('module-workflow-basic', $m->code());
        $this->assertContains('workflow.transitioned', $m->emits());
        $this->assertContains('resource.status_changed', $m->emits());
    }

    public function test_registry_returns_legal_transitions_from_state(): void
    {
        $transitions = WorkflowRegistry::transitionsFrom('customers', 'review');
        $this->assertCount(2, $transitions);
    }

    public function test_action_executes_legal_transition(): void
    {
        Event::fake();
        $customer = Customer::create(['name' => 'A', 'status' => 'draft']);
        $user = User::factory()->create();

        $result = (new TransitionResource)->execute(
            'customers', $customer, 'review', null, null, $user
        );

        $this->assertSame('review', $result['model']->status);
        $this->assertSame('draft', $result['history']->from_status);
        Event::assertDispatched('workflow.transitioned');
        Event::assertDispatched('resource.status_changed');
    }

    public function test_action_rejects_illegal_transition(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'draft']);
        $user = User::factory()->create();

        $this->expectException(\App\Core\DomainException::class);
        (new TransitionResource)->execute('customers', $customer, 'archived', null, null, $user);
    }

    public function test_action_requires_permission_when_transition_declares_one(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'review']);
        $user = User::factory()->create();

        try {
            (new TransitionResource)->execute('customers', $customer, 'published', 'ok', null, $user);
            $this->fail('expected FORBIDDEN');
        } catch (\App\Core\DomainException $e) {
            $this->assertSame(403, $e->httpStatus);
        }
    }

    public function test_action_requires_comment(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'review']);
        $user = $this->userWithPermissions(['customers:publish']);

        try {
            (new TransitionResource)->execute('customers', $customer, 'published', null, null, $user);
            $this->fail('expected VALIDATION_FAILED');
        } catch (\App\Core\DomainException $e) {
            $this->assertSame(422, $e->httpStatus);
        }
    }

    public function test_api_transition_unauthenticated_returns_401(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'draft']);
        $this->postJson("/admin/customers/{$customer->id}/transition", ['to_status' => 'review'])
            ->assertStatus(401);
    }

    public function test_api_transition_requires_workflows_manage_permission(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'draft']);
        Sanctum::actingAs(User::factory()->create());
        $this->postJson("/admin/customers/{$customer->id}/transition", ['to_status' => 'review'])
            ->assertStatus(403);
    }

    public function test_api_transition_invalid_returns_409(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'draft']);
        Sanctum::actingAs($this->userWithPermissions(['workflows:manage']));

        $this->postJson("/admin/customers/{$customer->id}/transition", ['to_status' => 'archived'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'invalid_transition');
    }

    public function test_api_transition_success_updates_state(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'draft']);
        Sanctum::actingAs($this->userWithPermissions(['workflows:manage']));

        $response = $this->postJson("/admin/customers/{$customer->id}/transition", ['to_status' => 'review']);
        $response->assertOk();
        $response->assertJsonPath('item.status', 'review');
        $response->assertJsonPath('transition.to_status', 'review');
    }

    public function test_api_available_transitions_returns_list(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'review']);
        Sanctum::actingAs($this->userWithPermissions(['workflows:view']));

        $response = $this->getJson("/api/customers/{$customer->id}/transitions");
        $response->assertOk();
        $available = $response->json('available_transitions');
        $this->assertCount(2, $available);
    }

    public function test_api_history_returns_recent_first(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'draft']);
        $user = $this->userWithPermissions(['workflows:view']);

        (new TransitionResource)->execute('customers', $customer, 'review', null, null, $user);

        Sanctum::actingAs($user);
        $response = $this->getJson("/api/customers/{$customer->id}/transition-history");
        $response->assertOk();
        $response->assertJsonStructure(['items', 'page', 'per_page', 'total']);
        $this->assertGreaterThan(0, $response->json('total'));
    }

    public function test_api_unknown_resource_returns_404(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['workflows:manage']));
        $this->postJson('/admin/unknown/1/transition', ['to_status' => 'x'])
            ->assertStatus(404)
            ->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    public function test_api_missing_to_status_returns_422(): void
    {
        $customer = Customer::create(['name' => 'A', 'status' => 'draft']);
        Sanctum::actingAs($this->userWithPermissions(['workflows:manage']));

        $this->postJson("/admin/customers/{$customer->id}/transition", [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_FAILED');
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
