<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Setting;

class MemberSiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['site_name',      '會員中心', 'string', true],
            ['support_email',  'support@example.com', 'string', true],
            ['terms_url',      '/terms',    'string', true],
            ['privacy_url',    '/privacy',  'string', true],
        ] as [$k, $v, $t, $p]) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v, 'type' => $t, 'is_public' => $p]);
        }
    }
}
