<?php

namespace Modules\Email\Listeners;

use App\Core\EventEnvelope;
use App\Models\User;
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
        $userId = $payload['user_id'] ?? null;

        if ($userId === null) {
            return;
        }

        // Look up email server-side to keep the producer payload minimal.
        $user = User::find($userId);
        if (! $user || ! $user->email) {
            return;
        }

        try {
            $this->dispatcher->sendByTemplate('password_reset', $user->email, [
                'user_id' => (string) $user->id,
                'email' => $user->email,
                'name' => (string) $user->name,
            ]);
        } catch (\Throwable $e) {
            Log::warning('UserPasswordResetListener: dispatch failed', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
