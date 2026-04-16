<?php

namespace Modules\FormBuilder\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\FormBuilder\Models\FormDefinition;

class LeadIntakeFormSeeder extends Seeder
{
    public function run(): void
    {
        FormDefinition::firstOrCreate(
            ['form_key' => 'lead-intake'],
            [
                'name'                => 'Lead Intake',
                'description'         => '新案件詢問表單，送出後會自動進入 workflow。',
                'is_active'           => true,
                'notification_emails' => ['sales@example.com'],
            ],
        );
    }
}
