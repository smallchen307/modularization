<?php

namespace Demos\DemoBMarketingForm\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Form\Models\Form;
use Modules\Form\Models\FormSubmission;
use Modules\Settings\Models\Setting;
use Tests\TestCase;

/**
 * Demo B (spec Ch.14.2 + Ch.6): Marketing + contact form.
 * DoD: 瀏覽 → 送出 → 後端驗證 submission → 後台 settings 修改立即反映。
 */
class DemoBE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_submit_and_persists_submission(): void
    {
        Event::fake();
        $form = Form::create([
            'slug' => 'contact',
            'name' => '聯絡我們',
            'schema' => [
                ['name' => 'name',    'type' => 'text',     'required' => true],
                ['name' => 'email',   'type' => 'email',    'required' => true],
                ['name' => 'phone',   'type' => 'text',     'required' => false],
                ['name' => 'message', 'type' => 'textarea', 'required' => true, 'max' => 5000],
            ],
            'is_active' => true,
        ]);

        $response = $this->postJson("/forms/{$form->slug}/submit", [
            'name' => '王大明',
            'email' => 'ming@example.com',
            'phone' => '0912345678',
            'message' => '詢價',
        ])->assertStatus(201);

        $submissionId = $response->json('submission_id');
        $this->assertNotNull($submissionId);
        $this->assertDatabaseHas('form_submissions', ['id' => $submissionId]);
        Event::assertDispatched('form.submitted');
    }

    public function test_settings_change_reflected_in_public_endpoint(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'site_name'],
            ['value' => 'Old Name', 'type' => 'string', 'is_public' => true]
        );

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonFragment(['site_name' => 'Old Name']);

        Setting::where('key', 'site_name')->update(['value' => 'New Name']);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonFragment(['site_name' => 'New Name']);
    }
}
