<?php

namespace Modules\Content\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Content\Models\Category;
use Modules\Content\Models\Post;
use Modules\Content\Module;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-content (FR-CONTENT-001..008 + Ch.7.15).
 */
class ContentModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-content', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertContains('module-auth', $m->dependencies());
        $this->assertContains('module-file-upload', $m->dependencies());
        $this->assertContains('post.published', $m->emits());
        $this->assertContains('post.unpublished', $m->emits());
        $this->assertContains('post.updated', $m->emits());
        $this->assertContains('post.deleted', $m->emits());
        $this->assertContains('posts:manage', $m->permissions());
        $this->assertContains('categories:manage', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(13, $m->routes());
    }

    // ------------------------------------------------------------------
    // 2. Public GET posts only returns published + published_at <= now
    // ------------------------------------------------------------------

    public function test_public_list_returns_only_published_and_past_published_at(): void
    {
        Post::create($this->postData(['status' => 'draft',     'slug' => 'draft-post',   'published_at' => null]));
        Post::create($this->postData(['status' => 'published', 'slug' => 'pub-post',     'published_at' => now()->subHour()]));
        Post::create($this->postData(['status' => 'archived',  'slug' => 'archive-post', 'published_at' => now()->subDay()]));

        $response = $this->getJson('/api/posts');

        $response->assertOk();
        $items = $response->json('items');
        $slugs = array_column($items, 'slug');

        $this->assertContains('pub-post', $slugs);
        $this->assertNotContains('draft-post', $slugs);
        $this->assertNotContains('archive-post', $slugs);
    }

    // ------------------------------------------------------------------
    // 3. Public GET posts — future published_at does not appear
    // ------------------------------------------------------------------

    public function test_public_list_excludes_future_published_at(): void
    {
        Post::create($this->postData(['status' => 'published', 'slug' => 'future-post', 'published_at' => now()->addDay()]));
        Post::create($this->postData(['status' => 'published', 'slug' => 'visible-post', 'published_at' => now()->subMinute()]));

        $response = $this->getJson('/api/posts');

        $response->assertOk();
        $slugs = array_column($response->json('items'), 'slug');

        $this->assertContains('visible-post', $slugs);
        $this->assertNotContains('future-post', $slugs);
    }

    // ------------------------------------------------------------------
    // 4. Public show by slug — published returns 200
    // ------------------------------------------------------------------

    public function test_public_show_published_post_returns_200(): void
    {
        Post::create($this->postData(['status' => 'published', 'slug' => 'good-post', 'published_at' => now()->subHour()]));

        $response = $this->getJson('/api/posts/good-post');

        $response->assertOk();
        $response->assertJsonPath('item.slug', 'good-post');
    }

    // ------------------------------------------------------------------
    // 5. Public show by slug — draft returns 404 RESOURCE_NOT_FOUND
    // ------------------------------------------------------------------

    public function test_public_show_draft_post_returns_404(): void
    {
        Post::create($this->postData(['status' => 'draft', 'slug' => 'hidden-post', 'published_at' => null]));

        $response = $this->getJson('/api/posts/hidden-post');

        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    // ------------------------------------------------------------------
    // 6. Public list shape is {items, page, per_page, total}
    // ------------------------------------------------------------------

    public function test_public_list_shape_is_correct(): void
    {
        $response = $this->getJson('/api/posts');

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total', $data);
    }

    // ------------------------------------------------------------------
    // 7. Admin GET posts — unauthenticated returns 401
    // ------------------------------------------------------------------

    public function test_admin_list_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/posts')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 8. Admin POST — authenticated but no permission returns 403
    // ------------------------------------------------------------------

    public function test_admin_store_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/admin/posts', $this->postData())->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 9. Create draft does NOT emit post.published
    // ------------------------------------------------------------------

    public function test_create_draft_does_not_emit_post_published(): void
    {
        Event::fake();
        $user = $this->makeUserWithPostsManage();
        Sanctum::actingAs($user);

        $this->postJson('/admin/posts', $this->postData(['status' => 'draft', 'slug' => 'my-draft']));

        Event::assertNotDispatched('post.published');
    }

    // ------------------------------------------------------------------
    // 10. Create directly published emits post.published + auto fills published_at
    // ------------------------------------------------------------------

    public function test_create_published_emits_event_and_fills_published_at(): void
    {
        Event::fake();
        $user = $this->makeUserWithPostsManage();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/posts', $this->postData([
            'status'       => 'published',
            'slug'         => 'instant-publish',
            'published_at' => null,
        ]));

        $response->assertOk();
        $this->assertNotNull($response->json('item.published_at'));

        Event::assertDispatched('post.published');
    }

    // ------------------------------------------------------------------
    // 11. Update status draft → published emits post.published
    // ------------------------------------------------------------------

    public function test_update_draft_to_published_emits_post_published(): void
    {
        $post = Post::create($this->postData(['status' => 'draft', 'slug' => 'to-publish']));

        Event::fake();
        $user = $this->makeUserWithPostsManage();
        Sanctum::actingAs($user);

        $this->putJson("/admin/posts/{$post->id}", $this->postData([
            'status' => 'published',
            'slug'   => 'to-publish',
        ]));

        Event::assertDispatched('post.published');
    }

    // ------------------------------------------------------------------
    // 12. Update status published → archived emits post.unpublished
    // ------------------------------------------------------------------

    public function test_update_published_to_archived_emits_post_unpublished(): void
    {
        $post = Post::create($this->postData([
            'status'       => 'published',
            'slug'         => 'to-archive',
            'published_at' => now()->subHour(),
        ]));

        Event::fake();
        $user = $this->makeUserWithPostsManage();
        Sanctum::actingAs($user);

        $this->putJson("/admin/posts/{$post->id}", $this->postData([
            'status' => 'archived',
            'slug'   => 'to-archive',
        ]));

        Event::assertDispatched('post.unpublished');
    }

    // ------------------------------------------------------------------
    // 13. Update title (dirty) emits post.updated
    // ------------------------------------------------------------------

    public function test_update_title_dirty_emits_post_updated(): void
    {
        $post = Post::create($this->postData(['status' => 'draft', 'slug' => 'editable']));

        Event::fake();
        $user = $this->makeUserWithPostsManage();
        Sanctum::actingAs($user);

        $this->putJson("/admin/posts/{$post->id}", $this->postData([
            'title'  => 'Updated Title',
            'status' => 'draft',
            'slug'   => 'editable',
        ]));

        Event::assertDispatched('post.updated');
    }

    // ------------------------------------------------------------------
    // 14. DELETE soft-deletes + emits post.deleted
    // ------------------------------------------------------------------

    public function test_delete_soft_deletes_and_emits_post_deleted(): void
    {
        Event::fake();
        $post = Post::create($this->postData(['slug' => 'to-delete']));

        $user = $this->makeUserWithPostsManage();
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/admin/posts/{$post->id}");

        $response->assertOk();
        $response->assertJsonPath('deleted', true);

        // Record still exists in DB (soft deleted)
        $this->assertSoftDeleted('posts', ['id' => $post->id]);

        Event::assertDispatched('post.deleted', function ($event, $payloads) use ($post) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['post_id'] ?? null) === $post->id;
        });
    }

    // ------------------------------------------------------------------
    // 15. QueryFilter filter[category_id] works correctly
    // ------------------------------------------------------------------

    public function test_public_list_filter_by_category_id(): void
    {
        $cat = Category::create(['name' => 'Tech', 'slug' => 'tech', 'sort' => 0]);
        Post::create($this->postData([
            'slug'        => 'tech-post',
            'status'      => 'published',
            'published_at' => now()->subHour(),
            'category_id' => $cat->id,
        ]));
        Post::create($this->postData([
            'slug'        => 'other-post',
            'status'      => 'published',
            'published_at' => now()->subHour(),
            'category_id' => null,
        ]));

        $response = $this->getJson('/api/posts?filter[category_id]='.$cat->id);

        $response->assertOk();
        $items = $response->json('items');
        $this->assertCount(1, $items);
        $this->assertSame('tech-post', $items[0]['slug']);
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function postData(array $overrides = []): array
    {
        return array_merge([
            'title'  => 'Test Post',
            'slug'   => 'test-post',
            'body'   => '<p>Hello world</p>',
            'status' => 'draft',
        ], $overrides);
    }

    private function makeUserWithPostsManage(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Content Manager', 'slug' => 'content_manager_'.uniqid()]);
        $role->permissions()->create(['permission_key' => 'posts:manage']);
        $role->permissions()->create(['permission_key' => 'categories:manage']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
