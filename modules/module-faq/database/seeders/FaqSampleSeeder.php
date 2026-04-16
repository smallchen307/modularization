<?php

namespace Modules\Faq\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Faq\Models\Faq;
use Modules\Faq\Models\FaqCategory;

class FaqSampleSeeder extends Seeder
{
    public function run(): void
    {
        $cat = FaqCategory::firstOrCreate(
            ['slug' => 'general'],
            ['name' => '一般問題', 'sort' => 1, 'is_active' => true],
        );

        $faqs = [
            ['question' => '你們提供哪些服務？', 'answer' => '<p>我們提供品牌官網設計、RWD 開發、SEO 基礎配置、基本 CMS 後台。</p>'],
            ['question' => '開發時程通常多久？',   'answer' => '<p>單一官網約 2–4 週，視需求複雜度而定；含電商或客製功能約 4–8 週。</p>'],
            ['question' => '上線後是否提供維護？', 'answer' => '<p>前三個月免費 bug 修復；長期維護另有月費方案可選。</p>'],
        ];

        foreach ($faqs as $i => $row) {
            Faq::firstOrCreate(
                ['question' => $row['question']],
                [
                    'category_id' => $cat->id,
                    'answer'      => $row['answer'],
                    'sort'        => $i + 1,
                    'is_active'   => true,
                ],
            );
        }
    }
}
