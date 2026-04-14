<?php

namespace Modules\Email\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\Email\Services\EmailDispatcher;

class UserRegisteredListener
{
    public function __construct(
        private readonly EmailDispatcher $dispatcher,
    ) {}

    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        $email = $payload['email'] ?? null;

        if ($email === null) {
            Log::warning('UserRegisteredListener: missing email in payload.');
            return;
        }

        try {
            $this->dispatcher->sendByTemplate('welcome', $email, [
                'user_id' => (string) ($payload['user_id'] ?? ''),
                'email'   => $email,
            ]);
        } catch (\Throwable $e) {
            Log::warning('UserRegisteredListener: dispatch failed', ['error' => $e->getMessage()]);
        }
    }
}
