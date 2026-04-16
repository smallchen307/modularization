<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\Category;
use Modules\Content\Models\Post;

/**
 * 建 5 篇示範文章，跨 brand-site 和 blog preset 使用：
 *  - brand-site 以「最新消息」形式顯示
 *  - blog 以「文章列表」形式顯示，跨 category
 *
 * 若 BlogCategoriesSeeder 沒先跑，自己 ensure 一個 default category
 * 避免 null FK；blog preset 會先跑 BlogCategoriesSeeder 得到分類細節。
 */
class PostsSampleSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure at least one category exists so posts have a sensible default
        // even when this preset doesn't include BlogCategoriesSeeder
        // (e.g. brand-site uses Posts but only as 「最新消息」, not blog).
        if (Category::count() === 0) {
            Category::firstOrCreate(
                ['slug' => 'general'],
                ['name' => '一般', 'sort' => 1, 'is_active' => true],
            );
        }
        $cats = Category::all()->keyBy('slug');
        $defaultCategoryId = $cats->first()?->id;

        $posts = [
            ['title' => '歡迎來到我們的官網',    'slug' => 'welcome',       'category' => 'news',
             'excerpt' => '官網正式上線，感謝長久以來的支持。',
             'body' => '<p>我們致力於提供最優質的服務與內容。</p><p>期待與您攜手共創新里程。</p>'],

            ['title' => '新服務上線通知',       'slug' => 'new-service',    'category' => 'news',
             'excerpt' => '即日起推出三項新服務，歡迎立即預約。',
             'body' => '<p>我們新增了三項服務項目，詳情請參閱服務頁面。</p>'],

            ['title' => '客戶案例分享',          'slug' => 'case-study-1',   'category' => 'opinion',
             'excerpt' => '看看我們如何協助客戶解決真實問題。',
             'body' => '<p>客戶 A 原本面臨...，透過我們的服務後...。</p>'],

            ['title' => '5 個你該知道的產業趨勢', 'slug' => 'trends-2026',    'category' => 'tutorial',
             'excerpt' => '2026 年產業動向全面解析。',
             'body' => '<p>本文整理 5 個最值得關注的趨勢：...</p>'],

            ['title' => '品牌設計的三大原則',    'slug' => 'brand-principles','category' => 'tutorial',
             'excerpt' => '打造好品牌的起點。',
             'body' => '<p>一、清楚的定位。二、一致的視覺。三、誠實的溝通。</p>'],
        ];

        foreach ($posts as $i => $row) {
            // Post 有 SoftDeletes + unique slug — 重跑時 withTrashed 避免
            // 撞 UNIQUE；找到軟刪的就 restore。
            $existing = Post::withTrashed()->where('slug', $row['slug'])->first();
            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                continue;
            }
            Post::create([
                'slug'         => $row['slug'],
                'title'        => $row['title'],
                'excerpt'      => $row['excerpt'],
                'body'         => $row['body'],
                'category_id'  => $cats[$row['category']]->id ?? $defaultCategoryId,
                'status'       => 'published',
                'published_at' => now()->subDays(5 - $i),
            ]);
        }
    }
}
