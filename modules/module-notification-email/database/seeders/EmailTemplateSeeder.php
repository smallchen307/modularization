<?php

namespace Modules\Email\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Email\Models\EmailTemplate;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'slug'      => 'welcome',
                'name'      => 'Welcome Email',
                'subject'   => 'Welcome, {{email}}!',
                'body_html' => '<h1>Welcome!</h1><p>Hi {{email}}, your account (ID: {{user_id}}) has been created.</p>',
                'variables' => ['user_id', 'email'],
                'is_active' => true,
            ],
            [
                'slug'      => 'password_reset',
                'name'      => 'Password Reset',
                'subject'   => 'Reset Your Password',
                'body_html' => '<h1>Password Reset</h1><p>Hello {{email}}, please click the link to reset your password. (user_id: {{user_id}})</p>',
                'variables' => ['user_id', 'email'],
                'is_active' => true,
            ],
            [
                'slug'      => 'form_submitted',
                'name'      => 'Form Submitted Notification',
                'subject'   => 'New Form Submission: {{form_slug}}',
                'body_html' => '<h1>New Submission</h1><p>Form <strong>{{form_slug}}</strong> received a new submission (ID: {{submission_id}}).</p>',
                'variables' => ['form_slug', 'submission_id'],
                'is_active' => true,
            ],
        ];

        foreach ($templates as $data) {
            EmailTemplate::firstOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
