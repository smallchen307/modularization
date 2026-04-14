<?php

namespace Modules\Email\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\Email\Services\EmailDispatcher;

class FormSubmittedListener
{
    public function __construct(
        private readonly EmailDispatcher $dispatcher,
    ) {}

    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        $slug          = $payload['slug'] ?? null;
        $submissionId  = $payload['submission_id'] ?? null;
        $notifyEmails  = $payload['notify_emails'] ?? [];

        if (empty($notifyEmails)) {
            // No notification recipients configured — nothing to do.
            return;
        }

        foreach ($notifyEmails as $email) {
            $this->dispatcher->sendByTemplate('form_submitted', $email, [
                'form_slug'     => (string) ($slug ?? ''),
                'submission_id' => (string) ($submissionId ?? ''),
            ]);
        }
    }
}
