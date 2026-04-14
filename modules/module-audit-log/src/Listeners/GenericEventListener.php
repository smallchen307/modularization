<?php

namespace Modules\AuditLog\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\AuditLog\Services\AuditRecorder;

/**
 * Generic listener that forwards any subscribed event into the audit log.
 * Must NOT emit any further events (Ch.34.1.4 log-only rule).
 */
class GenericEventListener
{
    public function __construct(private readonly AuditRecorder $recorder) {}

    public function __invoke(EventEnvelope $envelope): void
    {
        try {
            $payload = $envelope->payload;
            $userId  = $payload['user_id'] ?? null;

            $this->recorder->write($envelope->name, $payload, $userId);
        } catch (\Throwable $e) {
            Log::warning('[audit-log] GenericEventListener failed to persist', [
                'event' => $envelope->name,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
