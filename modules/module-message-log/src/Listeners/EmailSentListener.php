<?php

namespace Modules\MessageLog\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\MessageLog\Models\MessageLog;

/**
 * Persists a sent record for every email.sent event.
 * Must NOT emit any further events (Ch.34.1.4 log-only listener rule).
 */
class EmailSentListener
{
    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        try {
            MessageLog::create([
                'channel'      => 'email',
                'template_key' => $payload['template_slug'] ?? null,
                'recipient'    => $payload['to'] ?? '',
                'subject'      => $payload['subject'] ?? null,
                'body_preview' => isset($payload['body_preview'])
                    ? mb_substr($payload['body_preview'], 0, 500)
                    : null,
                'status'       => 'sent',
                'sent_at'      => now(),
                'attempted_at' => now(),
                'related_type' => $payload['related_type'] ?? null,
                'related_id'   => $payload['related_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[message-log] EmailSentListener failed to persist', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
