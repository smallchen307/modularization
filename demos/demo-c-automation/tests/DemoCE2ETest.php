<?php

namespace Demos\DemoCAutomation\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Form\Models\Form;
use Modules\Form\Models\FormSubmission;
use Modules\MessageLog\Models\MessageLog;
use Tests\TestCase;

/**
 * Demo C (spec Ch.14.3): Automation — form-builder + email + line + message-log + workflow.
 * DoD: 可配置 → 可提交 → 通知可追/重送 → 狀態可變更。
 * Smoke-level checks: submission lands in DB, message_logs table reachable.
 */
class DemoCE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_intake_submission_and_message_log_reachable(): void
    {
        Event::fake();

        $form = Form::create([
            'slug' => 'lead-intake',
            'name' => 'Lead Intake',
            'schema' => [
                ['name' => 'name',    'type' => 'text',     'required' => true],
                ['name' => 'email',   'type' => 'email',    'required' => true],
                ['name' => 'message', 'type' => 'textarea', 'required' => true, 'max' => 1000],
            ],
            'is_active' => true,
        ]);

        $this->postJson("/forms/{$form->slug}/submit", [
            'name' => 'Lead',
            'email' => 'lead@example.com',
            'message' => 'interested',
        ])->assertStatus(201);

        $this->assertSame(1, FormSubmission::count());
        Event::assertDispatched('form.submitted');

        MessageLog::create([
            'channel' => 'email',
            'recipient' => 'ops@example.com',
            'subject' => 'New Lead',
            'payload' => ['lead' => 'Lead'],
            'status' => 'sent',
        ]);
        $this->assertSame(1, MessageLog::count());
    }
}
