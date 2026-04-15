<?php

namespace Demos\DemoGContent\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Content\Models\Post;
use Tests\TestCase;

/**
 * Demo G (spec Ch.14.7): Content Publishing.
 * DoD: 後台建立文章 → 前台列表/內頁可讀 → 可下架。
 */
class DemoGE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_publish_and_unpublish_post_flow(): void
    {
        Post::create([
            'title' => '歡迎',
            'slug' => 'welcome',
            'body' => '<p>Hello world</p>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->getJson('/api/posts')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'welcome']);

        $this->getJson('/api/posts/welcome')
            ->assertOk()
            ->assertJsonFragment(['title' => '歡迎']);

        // Unpublish
        Post::where('slug', 'welcome')->update(['status' => 'archived']);

        $this->getJson('/api/posts')
            ->assertOk();
        $slugs = array_column($this->getJson('/api/posts')->json('items'), 'slug');
        $this->assertNotContains('welcome', $slugs);
    }
}
