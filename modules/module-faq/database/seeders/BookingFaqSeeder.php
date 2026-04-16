<?php

namespace Modules\Faq\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Faq\Models\Faq;
use Modules\Faq\Models\FaqCategory;

class BookingFaqSeeder extends Seeder
{
    public function run(): void
    {
        $cat = FaqCategory::firstOrCreate(
            ['slug' => 'booking'],
            ['name' => '預約相關', 'sort' => 1, 'is_active' => true],
        );

        $faqs = [
            ['question' => '如何更改或取消預約？', 'answer' => '<p>預約時間前 24 小時可免費改期/取消；不足 24 小時取消將酌收 50% 費用。</p>'],
            ['question' => '遲到會怎麼處理？',     'answer' => '<p>遲到 15 分鐘內請提前來電；逾時則視為取消並酌收費用。</p>'],
            ['question' => '需要提前多久預約？',   'answer' => '<p>建議提前 3 天以上，熱門時段（週末/晚間）建議提前 1 週。</p>'],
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
