<?php

namespace Modules\Email\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\Email\Services\EmailDispatcher;
use Modules\Form\Models\Form;

class FormSubmittedListener
{
    public function __construct(
        private readonly EmailDispatcher $dispatcher,
    ) {}

    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        $formId = $payload['form_id'] ?? null;
        $slug = $payload['slug'] ?? null;
        $submissionId = $payload['submission_id'] ?? null;

        if ($formId === null) {
            return;
        }

        // Producer (SubmitForm) only sends form_id/slug/submission_id;
        // listener fetches notify_emails directly so we never trust an
        // attacker-controlled payload to dictate recipients.
        $form = Form::find($formId);
        if (! $form) {
            return;
        }

        $recipients = $form->notify_emails ?? [];
        if (empty($recipients)) {
            return;
        }

        foreach ($recipients as $email) {
            try {
                $this->dispatcher->sendByTemplate('form_submitted', $email, [
                    'form_slug' => (string) ($slug ?? $form->slug),
                    'submission_id' => (string) ($submissionId ?? ''),
                ]);
            } catch (\Throwable $e) {
                Log::warning('FormSubmittedListener: dispatch failed', [
                    'form_id' => $formId,
                    'to' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
