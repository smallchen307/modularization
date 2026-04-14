<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Services\SettingsStore;

/**
 * Seeds baseline application settings via SettingsStore so type casting is consistent.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $store = app(SettingsStore::class);

        $store->set('site_name',         '我的網站',      'string', null, true);
        $store->set('site_description',  '描述',          'string', null, true);
        $store->set('timezone',          'Asia/Taipei',   'string', null, true);
        $store->set('currency',          'TWD',           'string', null, true);
        $store->set('tax_rate',          0.05,            'float',  null, false);
        $store->set('maintenance_mode',  false,           'bool',   null, true);
    }
}
