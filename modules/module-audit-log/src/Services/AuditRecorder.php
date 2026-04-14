<?php

namespace Modules\AuditLog\Services;

use Modules\AuditLog\Models\AuditLog;

/**
 * Writes a single audit record to the database.
 * Must NOT emit any events (Ch.34.1.4 log-only rule).
 */
class AuditRecorder
{
    /**
     * Persist one audit log entry derived from a domain event.
     *
     * Action resolution from event name prefix:
     *   *.created      → create
     *   *.updated      → update
     *   *.deleted      → delete
     *   order.paid / booking.confirmed / workflow.transitioned / user.role_* / *.transition → transition
     *   anything else  → other
     */
    public function write(string $eventName, array $payload, ?int $userId = null): AuditLog
    {
        return AuditLog::create([
            'user_id'       => $userId ?? ($payload['user_id'] ?? null),
            'action'        => $this->resolveAction($eventName),
            'resource_type' => $this->resolveResourceType($eventName, $payload),
            'resource_id'   => $payload['resource_id'] ?? $payload['id'] ?? null,
            'changes'       => $this->resolveChanges($payload),
            'ip'            => $payload['ip'] ?? null,
            'user_agent'    => isset($payload['user_agent'])
                ? mb_substr($payload['user_agent'], 0, 500)
                : null,
            'event_name'    => $eventName,
        ]);
    }

    private function resolveAction(string $eventName): string
    {
        $transitions = [
            'order.paid', 'order.shipped', 'order.completed', 'order.cancelled', 'order.refunded',
            'booking.confirmed', 'booking.cancelled', 'booking.completed', 'booking.no_show',
            'invoice.issued', 'invoice.voided', 'invoice.allowance_created',
            'workflow.transitioned',
            'user.role_assigned', 'user.role_revoked',
            'user.logged_in', 'user.password_reset', 'user.anonymized',
            'settings.updated',
        ];

        if (str_ends_with($eventName, '.created') || str_ends_with($eventName, '.registered')) {
            return 'create';
        }

        if (str_ends_with($eventName, '.updated')) {
            return 'update';
        }

        if (str_ends_with($eventName, '.deleted')) {
            return 'delete';
        }

        if (in_array($eventName, $transitions, true)) {
            return 'transition';
        }

        return 'other';
    }

    private function resolveResourceType(string $eventName, array $payload): string
    {
        if (isset($payload['resource_type'])) {
            return $payload['resource_type'];
        }

        // Derive from event prefix (e.g. "order.paid" → "order")
        $dot = strpos($eventName, '.');
        if ($dot !== false) {
            return substr($eventName, 0, $dot);
        }

        return $eventName;
    }

    private function resolveChanges(array $payload): ?array
    {
        if (isset($payload['changes']) && is_array($payload['changes'])) {
            return $payload['changes'];
        }

        // Store a trimmed snapshot — drop large blobs
        $trimmed = array_filter($payload, fn ($v) => ! is_array($v) || count($v) <= 20);

        if (empty($trimmed)) {
            return null;
        }

        return ['payload' => $trimmed];
    }
}
