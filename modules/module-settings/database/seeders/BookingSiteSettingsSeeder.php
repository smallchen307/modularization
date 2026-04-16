<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Setting;

class BookingSiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['site_name',       '您的服務店名', 'string', true],
            ['site_tagline',    '專業服務，線上預約', 'string', true],
            ['contact_phone',   '02-0000-0000',  'string', true],
            ['business_hours',  '週一~週日 09:00-20:00', 'string', true],
            ['address',         '台北市信義區市府路 1 號', 'string', true],
        ] as [$k, $v, $t, $p]) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v, 'type' => $t, 'is_public' => $p]);
        }
    }
}
