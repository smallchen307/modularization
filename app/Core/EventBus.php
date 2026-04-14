<?php

namespace App\Core;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around Laravel Event dispatcher that enforces Ch.24 event bus
 * standards: depth limit (Ch.34.1) and structured payload.
 */
class EventBus
{
    public const MAX_DEPTH = 5;

    public static function emit(string $event, array $payload = [], int $depth = 0): void
    {
        if ($depth > self::MAX_DEPTH) {
            Log::error('Event depth exceeded', ['event' => $event, 'depth' => $depth]);
            throw new \RuntimeException("Event {$event} exceeded max depth {$depth}");
        }

        $payload['_event'] = $event;
        $payload['_depth'] = $depth;
        $payload['_emitted_at'] = now()->toIso8601String();

        Event::dispatch($event, $payload);
    }

    public static function listen(string $event, callable $listener): void
    {
        Event::listen($event, $listener);
    }
}
