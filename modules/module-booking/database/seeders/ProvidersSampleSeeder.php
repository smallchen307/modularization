<?php

namespace Modules\Booking\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Booking\Models\Provider;
use Modules\Booking\Models\ProviderSchedule;
use Modules\Booking\Models\Service;

class ProvidersSampleSeeder extends Seeder
{
    public function run(): void
    {
        $provider = Provider::firstOrCreate(
            ['name' => '示範服務者'],
            ['bio' => '擁有多年實務經驗，歡迎預約諮詢。', 'is_active' => true],
        );

        // 週一到週日 09:00-18:00 排班
        for ($d = 0; $d < 7; $d++) {
            ProviderSchedule::firstOrCreate(
                ['provider_id' => $provider->id, 'day_of_week' => $d],
                ['start_time' => '09:00:00', 'end_time' => '18:00:00', 'is_available' => true],
            );
        }

        // 綁所有現有 services
        $serviceIds = Service::pluck('id')->all();
        if ($serviceIds) {
            $provider->services()->syncWithoutDetaching($serviceIds);
        }
    }
}
