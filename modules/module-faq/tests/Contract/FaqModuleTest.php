<?php

namespace Modules\Faq\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Faq\Models\Faq;
use Modules\Faq\Models\FaqCategory;
use Modules\Faq\Module;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-faq (FR-FAQ-001..007 + Ch.7.24 + Ch.32.26).
 */
class FaqModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-faq', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('faq.updated', $m->emits());
        $this->assertContains('faq.deleted', $m->emits());
        $this->assertContains('faq_category.updated', $m->emits());
        $this->assertContains('faq_category.deleted', $m->emits());
        $this->assertContains('faqs:manage', $m->permissions());
        $this->assertContains('faq_categories:manage', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(12, $m->routes());
    }

    // ------------------------------------------------------------------
    // 2. Public GET /api/faqs only returns is_active=true faqs
    // ------------------------------------------------------------------

    public function test_public_list_returns_only_active_faqs(): void
    {
        Faq::create($this->faqData(['question' => 'Active FAQ',   'is_active' => true]));
        Faq::create($this->faqData(['question' => 'Inactive FAQ', 'is_active' => false]));

        $response = $this->getJson('/api/faqs');

        $response->assertOk();
        $items = $response->json('items');
        $questions = array_column($items, 'question');

        $this->assertContains('Active FAQ', $questions);
        $this->assertNotContains('Inactive FAQ', $questions);
    }

    // ------------------------------------------------------------------
    // 3. Public GET /api/faqs sort order: category.sort asc, faq.sort asc, id asc
    // ------------------------------------------------------------------

    public function test_public_list_sorted_correctly(): void
    {
        $catA = FaqCategory::create(['slug' => 'cat-a', 'name' => 'Cat A', 'sort' => 1, 'is_active' => true]);
        $catB = FaqCategory::create(['slug' => 'cat-b', 'name' => 'Cat B', 'sort' => 2, 'is_active' => true]);

        $faq1 = Faq::create($this->faqData(['question' => 'CatB FAQ1', 'category_id' => $catB->id, 'sort' => 1]));
        $faq2 = Faq::create($this->faqData(['question' => 'CatA FAQ2', 'category_id' => $catA->id, 'sort' => 2]));
        $faq3 = Faq::create($this->faqData(['question' => 'CatA FAQ1', 'category_id' => $catA->id, 'sort' => 1]));

        $response = $this->getJson('/api/faqs');

        $response->assertOk();
        $questions = array_column($response->json('items'), 'question');

        // Expected order: CatA (sort=1) → CatA FAQ1 (sort=1), CatA FAQ2 (sort=2), then CatB FAQ1
        $this->assertSame('CatA FAQ1', $questions[0]);
        $this->assertSame('CatA FAQ2', $questions[1]);
        $this->assertSame('CatB FAQ1', $questions[2]);
    }

    // ------------------------------------------------------------------
    // 4. Public GET /api/faqs list shape {items, page, per_page, total}
    // ------------------------------------------------------------------

    public function test_public_list_shape_is_correct(): void
    {
        $response = $this->getJson('/api/faqs');

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total', $data);
    }

    // ------------------------------------------------------------------
    // 5. Public GET /api/faqs ?category_id filter
    // ------------------------------------------------------------------

    public function test_public_list_filter_by_category_id(): void
    {
        $catA = FaqCategory::create(['slug' => 'cat-a', 'name' => 'Cat A', 'sort' => 1, 'is_active' => true]);
        $catB = FaqCategory::create(['slug' => 'cat-b', 'name' => 'Cat B', 'sort' => 2, 'is_active' => true]);

        Faq::create($this->faqData(['question' => 'CatA Question', 'category_id' => $catA->id]));
        Faq::create($this->faqData(['question' => 'CatB Question', 'category_id' => $catB->id]));

        $response = $this->getJson('/api/faqs?category_id='.$catA->id);

        $response->assertOk();
        $items = $response->json('items');
        $this->assertCount(1, $items);
        $this->assertSame('CatA Question', $items[0]['question']);
    }

    // ------------------------------------------------------------------
    // 6. Admin GET /admin/faqs unauthenticated returns 401
    // ------------------------------------------------------------------

    public function test_admin_list_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/faqs')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 7. Admin POST /admin/faqs without permission returns 403
    // ------------------------------------------------------------------

    public function test_admin_store_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/admin/faqs', $this->faqData())->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 8. POST create faq emits faq.updated with action=created
    // ------------------------------------------------------------------

    public function test_create_faq_emits_faq_updated_with_action_created(): void
    {
        Event::fake();
        $user = $this->makeUserWithFaqsManage();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/faqs', $this->faqData());

        $response->assertOk();
        $response->assertJsonPath('item.question', 'How do I get started?');

        Event::assertDispatched('faq.updated', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['action'] ?? null) === 'created';
        });
    }

    // ------------------------------------------------------------------
    // 9. PUT faq — only emits when dirty
    // ------------------------------------------------------------------

    public function test_update_faq_dirty_emits_event(): void
    {
        $faq = Faq::create($this->faqData(['question' => 'Original question']));

        Event::fake();
        $user = $this->makeUserWithFaqsManage();
        Sanctum::actingAs($user);

        // Update with a different question — dirty, should emit
        $this->putJson("/admin/faqs/{$faq->id}", $this->faqData(['question' => 'Updated question']));

        Event::assertDispatched('faq.updated', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['action'] ?? null) === 'updated';
        });
    }

    public function test_update_faq_not_dirty_does_not_emit(): void
    {
        $faq = Faq::create($this->faqData(['question' => 'Same question', 'answer' => '<p>Same answer</p>']));

        Event::fake();
        $user = $this->makeUserWithFaqsManage();
        Sanctum::actingAs($user);

        // Send exactly the same data — not dirty, should NOT emit
        $this->putJson("/admin/faqs/{$faq->id}", [
            'question' => 'Same question',
            'answer'   => '<p>Same answer</p>',
        ]);

        Event::assertNotDispatched('faq.updated');
    }

    // ------------------------------------------------------------------
    // 10. DELETE emits faq.deleted
    // ------------------------------------------------------------------

    public function test_delete_faq_emits_faq_deleted(): void
    {
        Event::fake();
        $faq = Faq::create($this->faqData());

        $user = $this->makeUserWithFaqsManage();
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/admin/faqs/{$faq->id}");

        $response->assertOk();
        $response->assertJsonPath('deleted', true);

        Event::assertDispatched('faq.deleted', function ($event, $payloads) use ($faq) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['faq_id'] ?? null) === $faq->id;
        });
    }

    // ------------------------------------------------------------------
    // 11. Answer with <script> is sanitized on write
    // ------------------------------------------------------------------

    public function test_answer_with_script_tag_is_sanitized(): void
    {
        $user = $this->makeUserWithFaqsManage();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/faqs', $this->faqData([
            'answer' => '<p>Safe content</p><script>alert("xss")</script>',
        ]));

        $response->assertOk();
        $faqId = $response->json('item.id');

        $faq = Faq::find($faqId);
        $this->assertStringNotContainsString('<script>', $faq->answer);
        $this->assertStringContainsString('Safe content', $faq->answer);
    }

    // ------------------------------------------------------------------
    // 12. FaqCategory CRUD basic tests
    // ------------------------------------------------------------------

    public function test_faq_category_create_and_retrieve(): void
    {
        Event::fake();
        $user = $this->makeUserWithFaqsManage();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/faq-categories', [
            'slug'      => 'general',
            'name'      => 'General',
            'sort'      => 0,
            'is_active' => true,
        ]);

        $response->assertOk();
        $this->assertSame('general', $response->json('item.slug'));
        $this->assertSame('General', $response->json('item.name'));

        Event::assertDispatched('faq_category.updated', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['action'] ?? null) === 'created';
        });
    }

    public function test_faq_category_delete_emits_event(): void
    {
        Event::fake();
        $category = FaqCategory::create(['slug' => 'to-delete', 'name' => 'To Delete', 'sort' => 0]);

        $user = $this->makeUserWithFaqsManage();
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/admin/faq-categories/{$category->id}");

        $response->assertOk();
        $response->assertJsonPath('deleted', true);

        Event::assertDispatched('faq_category.deleted', function ($event, $payloads) use ($category) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['faq_category_id'] ?? null) === $category->id;
        });
    }

    public function test_public_faq_categories_list_only_active(): void
    {
        FaqCategory::create(['slug' => 'active-cat',   'name' => 'Active',   'sort' => 0, 'is_active' => true]);
        FaqCategory::create(['slug' => 'inactive-cat', 'name' => 'Inactive', 'sort' => 0, 'is_active' => false]);

        $response = $this->getJson('/api/faq-categories');

        $response->assertOk();
        $names = array_column($response->json('items'), 'name');

        $this->assertContains('Active', $names);
        $this->assertNotContains('Inactive', $names);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function faqData(array $overrides = []): array
    {
        return array_merge([
            'question' => 'How do I get started?',
            'answer'   => '<p>Just sign up and follow the steps.</p>',
            'is_active' => true,
            'sort'      => 0,
        ], $overrides);
    }

    private function makeUserWithFaqsManage(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'FAQ Manager', 'slug' => 'faq_manager_'.uniqid()]);
        $role->permissions()->create(['permission_key' => 'faqs:manage']);
        $role->permissions()->create(['permission_key' => 'faq_categories:manage']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
