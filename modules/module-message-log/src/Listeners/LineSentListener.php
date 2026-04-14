<?php

namespace Modules\MessageLog\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\MessageLog\Models\MessageLog;

/**
 * Persists a sent record for every line.sent event.
 * Must NOT emit any further events (Ch.34.1.4 log-only listener rule).
 */
class LineSentListener
{
    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        try {
            MessageLog::create([
                'channel'      => 'line',
                'template_key' => $payload['template_key'] ?? null,
                'recipient'    => $payload['recipient_line_id'] ?? '',
                'subject'      => null,
                'body_preview' => isset($payload['message'])
                    ? mb_substr($payload['message'], 0, 500)
                    : null,
                'status'       => 'sent',
                'sent_at'      => now(),
                'attempted_at' => now(),
                'related_type' => $payload['related_type'] ?? null,
                'related_id'   => $payload['related_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[message-log] LineSentListener failed to persist', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
