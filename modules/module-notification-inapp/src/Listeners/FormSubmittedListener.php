<?php

namespace Modules\Inapp\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\Inapp\Services\InappDispatcher;

class FormSubmittedListener
{
    public function __construct(
        private readonly InappDispatcher $dispatcher,
    ) {}

    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        $formId = $payload['form_id'] ?? null;
        $slug   = $payload['slug'] ?? null;
        $userId = $payload['user_id'] ?? null;

        // Try to notify the submitter when user_id is in the payload.
        if ($userId !== null) {
            try {
                $this->dispatcher->sendToUser(
                    (int) $userId,
                    '表單已送出',
                    $slug ? "表單「{$slug}」已成功送出。" : '您的表單已成功送出。',
                    'info',
                );
            } catch (\Throwable $e) {
                Log::warning('Inapp\FormSubmittedListener: dispatch failed', [
                    'form_id' => $formId,
                    'user_id' => $userId,
                    'error'   => $e->getMessage(),
                ]);
            }

            return;
        }

        // When form module is available, look up admin-role users via form notify_emails mapping.
        // If module-form is not installed or form not found, skip silently.
        if ($formId === null || ! class_exists(\Modules\Form\Models\Form::class)) {
            return;
        }

        try {
            $form = \Modules\Form\Models\Form::find($formId);
            if (! $form) {
                return;
            }

            // Notify users whose email matches notify_emails list.
            $notifyEmails = $form->notify_emails ?? [];
            if (empty($notifyEmails)) {
                return;
            }

            $users = \App\Models\User::whereIn('email', $notifyEmails)->get();
            foreach ($users as $user) {
                try {
                    $this->dispatcher->sendToUser(
                        $user->id,
                        '新表單送出通知',
                        "表單「{$form->slug}」收到新的送出。",
                        'info',
                    );
                } catch (\Throwable $e) {
                    Log::warning('Inapp\FormSubmittedListener: notify failed', [
                        'form_id' => $formId,
                        'user_id' => $user->id,
                        'error'   => $e->getMessage(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Inapp\FormSubmittedListener: unexpected error', [
                'form_id' => $formId,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}
