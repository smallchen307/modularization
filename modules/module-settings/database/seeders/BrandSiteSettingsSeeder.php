<?php

namespace Modules\Settings\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Settings\Models\Setting;

class BrandSiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $this->upsert('site_name',    '您的品牌名稱', 'string', true);
        $this->upsert('site_tagline', '用好設計，成就好品牌', 'string', true);
        $this->upsert('contact_email', 'hello@example.com', 'string', true);
        $this->upsert('contact_phone', '02-0000-0000',     'string', true);
        $this->upsert('contact_address', '台北市信義區市府路 1 號', 'string', true);
    }

    private function upsert(string $key, string $value, string $type, bool $public): void
    {
        Setting::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type, 'is_public' => $public],
        );
    }
}
