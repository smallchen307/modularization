<?php

namespace App\Core;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Ch.24 event bus + Ch.34.1 depth enforcement.
 * Depth is auto-incremented from parent envelope — callers never pass it.
 */
class EventBus
{
    public const MAX_DEPTH = 5;

    private static ?EventEnvelope $current = null;

    public static function emit(string $name, array $payload = []): EventEnvelope
    {
        $parentDepth = self::$current?->depth ?? -1;
        $depth = $parentDepth + 1;

        if ($depth > self::MAX_DEPTH) {
            throw new DomainException(
                'EVENT_DEPTH_EXCEEDED',
                "Event {$name} exceeded max depth ".self::MAX_DEPTH,
                500,
            );
        }

        $envelope = new EventEnvelope(
            name: $name,
            payload: $payload,
            depth: $depth,
            emittedAt: now()->toIso8601String(),
            requestId: request()?->header('X-Request-Id') ?? (string) Str::uuid(),
        );

        $previous = self::$current;
        self::$current = $envelope;

        try {
            Event::dispatch($name, [$envelope]);
        } finally {
            self::$current = $previous;
        }

        return $envelope;
    }

    public static function listen(string $event, callable $listener): void
    {
        Event::listen($event, $listener);
    }

    public static function current(): ?EventEnvelope
    {
        return self::$current;
    }
}
