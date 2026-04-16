<?php

namespace Modules\Booking\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Booking\Models\Service;

class ServicesSampleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'name' => '30 分諮詢',
                'slug' => 'consult-30',
                'description' => '快速評估需求與可行性。',
                'duration_minutes' => 30,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 15,
                'price' => 800,
                'max_capacity' => 1,
                'sort' => 1,
            ],
            [
                'name' => '60 分深度服務',
                'slug' => 'consult-60',
                'description' => '完整的需求討論與規劃建議。',
                'duration_minutes' => 60,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 15,
                'price' => 1500,
                'max_capacity' => 1,
                'sort' => 2,
            ],
        ] as $row) {
            Service::firstOrCreate(['slug' => $row['slug']], $row + ['is_active' => true]);
        }
    }
}
