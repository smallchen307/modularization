<?php

namespace Modules\MessageLog\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\MessageLog\Models\MessageLog;

/**
 * Persists a failed record for every line.failed event.
 * Must NOT emit any further events (Ch.34.1.4 log-only listener rule).
 */
class LineFailedListener
{
    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        // Encode http_status into error_message metadata (safe, no PII).
        $httpStatus    = $payload['http_status'] ?? null;
        $errorCode     = $payload['error_code'] ?? null;
        $errorMessage  = $httpStatus !== null
            ? "http_status:{$httpStatus}" . ($errorCode ? " code:{$errorCode}" : '')
            : ($errorCode ?? null);

        try {
            MessageLog::create([
                'channel'       => 'line',
                'template_key'  => $payload['template_key'] ?? null,
                'recipient'     => $payload['recipient_line_id'] ?? '',
                'subject'       => null,
                'body_preview'  => null,
                'status'        => 'failed',
                'error_message' => $errorMessage,
                'attempted_at'  => now(),
                'related_type'  => $payload['related_type'] ?? null,
                'related_id'    => $payload['related_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[message-log] LineFailedListener failed to persist', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
