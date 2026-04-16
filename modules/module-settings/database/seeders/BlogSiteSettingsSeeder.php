<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Setting;

class BlogSiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['site_name',    '部落格站台名稱',    'string', true],
            ['site_tagline', '分享想法、記錄學習', 'string', true],
            ['theme_color',  '#4f46e5',          'string', true],
            ['posts_per_page', '12',             'integer', true],
        ] as [$k, $v, $t, $p]) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v, 'type' => $t, 'is_public' => $p]);
        }
    }
}
