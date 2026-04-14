<?php

namespace Modules\MessageLog\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\MessageLog\Models\MessageLog;

/**
 * Persists a failed record for every email.failed event.
 * Must NOT emit any further events (Ch.34.1.4 log-only listener rule).
 */
class EmailFailedListener
{
    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        try {
            MessageLog::create([
                'channel'       => 'email',
                'template_key'  => $payload['template_slug'] ?? null,
                'recipient'     => $payload['to'] ?? '',
                'subject'       => $payload['subject'] ?? null,
                'body_preview'  => null,
                'status'        => 'failed',
                'error_message' => $payload['error'] ?? null,
                'attempted_at'  => now(),
                'related_type'  => $payload['related_type'] ?? null,
                'related_id'    => $payload['related_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[message-log] EmailFailedListener failed to persist', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
