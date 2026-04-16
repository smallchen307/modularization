<?php

namespace Modules\FormBuilder\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\FormBuilder\Models\FormDefinition;
use Modules\FormBuilder\Models\FormField;

class LeadIntakeFormSeeder extends Seeder
{
    public function run(): void
    {
        $form = FormDefinition::firstOrCreate(
            ['form_key' => 'lead-intake'],
            [
                'name'                => 'Lead Intake',
                'description'         => '新案件詢問表單，送出後會自動進入 workflow。',
                'is_active'           => true,
                'notification_emails' => ['sales@example.com'],
            ],
        );

        $fields = [
            ['field_key' => 'name',    'label' => '姓名',     'type' => 'text',     'is_required' => true, 'sort' => 1, 'validation_rules' => ['max:100']],
            ['field_key' => 'email',   'label' => 'Email',    'type' => 'email',    'is_required' => true, 'sort' => 2, 'validation_rules' => []],
            ['field_key' => 'message', 'label' => '需求說明', 'type' => 'textarea', 'is_required' => true, 'sort' => 3, 'validation_rules' => ['max:2000']],
            ['field_key' => 'budget',  'label' => '預算範圍', 'type' => 'select',   'is_required' => false,'sort' => 4,
             'options' => [
                 ['value' => 'under_50k', 'label' => '5 萬以下'],
                 ['value' => '50k_200k',  'label' => '5–20 萬'],
                 ['value' => 'over_200k', 'label' => '20 萬以上'],
             ],
             'validation_rules' => []],
        ];

        foreach ($fields as $f) {
            FormField::firstOrCreate(
                ['form_id' => $form->id, 'field_key' => $f['field_key']],
                array_merge($f, ['form_id' => $form->id]),
            );
        }
    }
}
