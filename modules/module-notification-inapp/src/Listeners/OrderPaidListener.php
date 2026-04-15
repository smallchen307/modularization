<?php

namespace Modules\Inapp\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;

class OrderPaidListener
{
    public function __invoke(EventEnvelope $envelope): void
    {
        // Stub: hook for future admin-facing "order paid" inapp notification.
        Log::info('Inapp\OrderPaidListener: order.paid received', [
            'payload' => $envelope->payload,
        ]);
    }
}
