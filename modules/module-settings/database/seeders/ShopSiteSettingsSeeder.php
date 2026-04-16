<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Setting;

class ShopSiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['site_name',        '您的商店名稱',  'string', true],
            ['site_tagline',     '精選好物，讓生活更好', 'string', true],
            ['contact_email',    'service@example.com',    'string', true],
            ['contact_phone',    '02-0000-0000',           'string', true],
            ['shipping_fee',     '100',                    'integer', true],
            ['free_shipping_min','1500',                   'integer', true],
        ] as [$k, $v, $t, $p]) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v, 'type' => $t, 'is_public' => $p]);
        }
    }
}
