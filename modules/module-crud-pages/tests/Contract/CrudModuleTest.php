<?php

namespace Modules\Crud\Tests\Contract;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Modules\Crud\Actions\CreateResource;
use Modules\Crud\Actions\DeleteResource;
use Modules\Crud\Actions\UpdateResource;
use Modules\Crud\Module;
use Modules\Crud\ResourceManifest;
use Modules\Crud\ResourceRegistry;
use Modules\Crud\Tests\Support\Customer;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

class CrudModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        ResourceRegistry::flush();

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        ResourceRegistry::register(new ResourceManifest(
            resourceKey: 'customers',
            label: '客戶',
            modelClass: Customer::class,
            fields: [
                'name' => ['type' => 'string', 'required' => true, 'searchable' => true, 'sortable' => true, 'rules' => ['string', 'max:120']],
                'email' => ['type' => 'string', 'required' => true, 'searchable' => true, 'rules' => ['email']],
                'status' => ['type' => 'string', 'filterable' => true, 'sortable' => true, 'rules' => ['in:active,suspended']],
            ],
        ));
    }

    protected function tearDown(): void
    {
        ResourceRegistry::flush();
        parent::tearDown();
    }

    public function test_module_manifest_declares_resource_events_and_rbac_dependency(): void
    {
        $m = new Module;
        $this->assertSame('module-crud-pages', $m->code());
        $this->assertSame(['module-auth', 'module-rbac-basic'], $m->dependencies());
        $this->assertSame([], $m->optionalDependencies());
        $this->assertContains('resource.created', $m->emits());
    }

    public function test_manifest_auto_derives_crud_permission_keys(): void
    {
        $m = ResourceRegistry::get('customers');
        $this->assertSame([
            'customers:view', 'customers:create', 'customers:update', 'customers:delete', 'customers:export',
        ], $m->permissionKeys());
    }

    public function test_create_action_emits_event(): void
    {
        Event::fake();
        $manifest = ResourceRegistry::get('customers');
        $model = (new CreateResource)->handle($manifest, ['name' => 'Bob', 'email' => 'bob@example.com', 'status' => 'active']);
        $this->assertSame('Bob', $model->name);
        Event::assertDispatched('resource.created');
    }

    public function test_update_action_only_emits_when_dirty(): void
    {
        Event::fake();
        $manifest = ResourceRegistry::get('customers');
        $model = Customer::create(['name' => 'X', 'email' => 'x@x.com', 'status' => 'active']);

        (new UpdateResource)->handle($manifest, $model, ['name' => 'X']);
        Event::assertNotDispatched('resource.updated');

        (new UpdateResource)->handle($manifest, $model, ['name' => 'Y']);
        Event::assertDispatched('resource.updated');
    }

    public function test_delete_action_emits_event(): void
    {
        Event::fake();
        $manifest = ResourceRegistry::get('customers');
        $model = Customer::create(['name' => 'X', 'email' => 'x@x.com']);
        (new DeleteResource)->handle($manifest, $model);
        Event::assertDispatched('resource.deleted');
    }

    public function test_api_list_requires_auth(): void
    {
        $this->getJson('/api/customers')->assertStatus(401);
    }

    public function test_api_list_requires_view_permission(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/customers')->assertStatus(403);
    }

    public function test_api_list_returns_list_contract_shape(): void
    {
        Customer::create(['name' => 'A', 'email' => 'a@a.com']);
        Customer::create(['name' => 'B', 'email' => 'b@b.com']);

        Sanctum::actingAs($this->userWithPermissions(['customers:view']));

        $response = $this->getJson('/api/customers?page=1&per_page=10');
        $response->assertOk();
        $response->assertJsonStructure(['items', 'page', 'per_page', 'total']);
        $response->assertJsonPath('total', 2);
    }

    public function test_api_list_respects_search_filter_sort(): void
    {
        Customer::create(['name' => 'Alice', 'email' => 'a@a.com', 'status' => 'active']);
        Customer::create(['name' => 'Bob', 'email' => 'b@b.com', 'status' => 'suspended']);

        Sanctum::actingAs($this->userWithPermissions(['customers:view']));

        $response = $this->getJson('/api/customers?filter[status]=active&q=Ali&sort=-name');
        $response->assertOk();
        $response->assertJsonPath('total', 1);
        $response->assertJsonPath('items.0.name', 'Alice');
    }

    public function test_api_create_validates_required_fields(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['customers:create']));
        $response = $this->postJson('/api/customers', []);
        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    public function test_api_create_requires_create_permission(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['customers:view']));
        $response = $this->postJson('/api/customers', ['name' => 'N', 'email' => 'n@n.com']);
        $response->assertStatus(403);
    }

    public function test_api_update_and_delete(): void
    {
        $m = Customer::create(['name' => 'A', 'email' => 'a@a.com']);
        Sanctum::actingAs($this->userWithPermissions([
            'customers:update', 'customers:delete', 'customers:view',
        ]));

        $this->putJson("/api/customers/{$m->id}", ['name' => 'Z'])
            ->assertOk()
            ->assertJsonPath('item.name', 'Z');

        $this->deleteJson("/api/customers/{$m->id}")
            ->assertOk()
            ->assertJsonPath('status', 'deleted');
    }

    public function test_unknown_resource_returns_404(): void
    {
        Sanctum::actingAs($this->userWithPermissions(['customers:view']));
        $this->getJson('/api/unknown-resource')
            ->assertStatus(404)
            ->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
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
