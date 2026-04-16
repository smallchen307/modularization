<?php

namespace Modules\Form\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Form\Models\Form;

class ContactFormSeeder extends Seeder
{
    public function run(): void
    {
        Form::firstOrCreate(
            ['slug' => 'contact'],
            [
                'name'        => '聯絡我們',
                'description' => '透過這張表單與我們聯絡，我們會在 1–2 個工作日內回覆。',
                'schema' => [
                    ['name' => 'name',    'label' => '姓名',     'type' => 'text',     'required' => true,  'max' => 100],
                    ['name' => 'email',   'label' => 'Email',    'type' => 'email',    'required' => true],
                    ['name' => 'phone',   'label' => '電話',     'type' => 'text',     'required' => false, 'max' => 50],
                    ['name' => 'message', 'label' => '需求說明', 'type' => 'textarea', 'required' => true,  'max' => 2000],
                ],
                'notify_emails' => ['hello@example.com'],
                'is_active'     => true,
            ],
        );
    }
}
