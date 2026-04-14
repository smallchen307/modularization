<?php

namespace App\Core;

readonly class EventEnvelope
{
    public function __construct(
        public string $name,
        public array $payload,
        public int $depth,
        public string $emittedAt,
        public string $requestId,
    ) {}

    public function toArray(): array
    {
        return [
            'event' => [
                'name' => $this->name,
                'depth' => $this->depth,
                'emitted_at' => $this->emittedAt,
                'request_id' => $this->requestId,
            ],
            'payload' => $this->payload,
        ];
    }
}
