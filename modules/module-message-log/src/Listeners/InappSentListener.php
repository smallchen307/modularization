<?php

namespace Modules\MessageLog\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\MessageLog\Models\MessageLog;

/**
 * FR-MSGLOG-004: capture notification_inapp.sent so in-app notifications
 * land in the unified message_logs table once module-notification-inapp
 * (Stage 21) starts emitting.
 */
class InappSentListener
{
    public function __invoke(EventEnvelope $envelope): void
    {
        try {
            $payload = $envelope->payload;

            MessageLog::create([
                'channel' => 'inapp',
                'template_key' => $payload['template_key'] ?? null,
                'recipient' => (string) ($payload['recipient'] ?? $payload['user_id'] ?? ''),
                'subject' => $payload['title'] ?? null,
                'body_preview' => isset($payload['body']) ? mb_substr((string) $payload['body'], 0, 500) : null,
                'status' => 'sent',
                'related_type' => $payload['related_type'] ?? null,
                'related_id' => $payload['related_id'] ?? null,
                'sent_at' => now(),
                'attempted_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[message-log] InappSentListener failed', ['error' => $e->getMessage()]);
        }
    }
}
