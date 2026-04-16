<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Setting;

class AdminSiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['system_name',    '管理後台',       'string', false],
            ['timezone',       'Asia/Taipei',    'string', false],
            ['date_format',    'Y-m-d H:i',      'string', false],
            ['items_per_page', '20',             'integer', false],
        ] as [$k, $v, $t, $p]) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v, 'type' => $t, 'is_public' => $p]);
        }
    }
}
