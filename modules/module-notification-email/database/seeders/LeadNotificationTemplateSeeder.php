<?php

namespace Modules\Email\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Email\Models\EmailTemplate;

class LeadNotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        EmailTemplate::firstOrCreate(
            ['slug' => 'lead-intake-new'],
            [
                'name'      => '新送件通知',
                'subject'   => '[Lead] 新送件：{{name}}',
                'body_html' => '<p>有新的 Lead 送件進來：</p>'
                               .'<ul><li>姓名：{{name}}</li><li>Email：{{email}}</li><li>需求：{{message}}</li></ul>'
                               .'<p>請登入後台處理：{{admin_url}}</p>',
                'variables' => ['name', 'email', 'message', 'admin_url'],
                'is_active' => true,
            ],
        );
    }
}
