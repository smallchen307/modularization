<?php

namespace Modules\Line\Actions;

use Modules\Line\Models\LineMessage;
use Modules\Line\Services\LineDispatcher;

class SendTestLineMessage
{
    public function __construct(
        private readonly LineDispatcher $dispatcher,
    ) {}

    /**
     * Send a test LINE push message to the given recipient.
     */
    public function handle(string $recipientLineId, string $message, ?int $userId = null): LineMessage
    {
        return $this->dispatcher->sendPush($recipientLineId, $message, $userId);
    }
}
