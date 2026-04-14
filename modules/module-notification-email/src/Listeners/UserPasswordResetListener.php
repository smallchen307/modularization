<?php

namespace Modules\Email\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;
use Modules\Email\Services\EmailDispatcher;

class UserPasswordResetListener
{
    public function __construct(
        private readonly EmailDispatcher $dispatcher,
    ) {}

    public function __invoke(EventEnvelope $envelope): void
    {
        $payload = $envelope->payload;

        $email = $payload['email'] ?? null;

        if ($email === null) {
            Log::warning('UserPasswordResetListener: missing email in payload.');
            return;
        }

        $this->dispatcher->sendByTemplate('password_reset', $email, [
            'user_id' => (string) ($payload['user_id'] ?? ''),
            'email'   => $email,
        ]);
    }
}
