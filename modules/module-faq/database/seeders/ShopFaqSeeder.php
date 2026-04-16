<?php

namespace Modules\Faq\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Faq\Models\Faq;
use Modules\Faq\Models\FaqCategory;

class ShopFaqSeeder extends Seeder
{
    public function run(): void
    {
        $cat = FaqCategory::firstOrCreate(
            ['slug' => 'shop'],
            ['name' => '購物須知', 'sort' => 1, 'is_active' => true],
        );

        $faqs = [
            ['question' => '運費怎麼計算？',       'answer' => '<p>本島宅配 NT$100，滿 NT$1,500 免運；離島與境外另計。</p>'],
            ['question' => '可以退貨嗎？',         'answer' => '<p>收到商品 7 日內可申請無理由退貨（商品須未使用、包裝完整）。</p>'],
            ['question' => '支援哪些付款方式？',    'answer' => '<p>信用卡一次付清、ATM 虛擬帳號、超商代碼、LINE Pay。</p>'],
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
