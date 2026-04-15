<?php

namespace Modules\Inapp\Listeners;

use App\Core\EventEnvelope;
use Illuminate\Support\Facades\Log;

class BookingCreatedListener
{
    public function __invoke(EventEnvelope $envelope): void
    {
        // Stub: hook for future admin-facing "new booking" inapp notification.
        Log::info('Inapp\BookingCreatedListener: booking.created received', [
            'payload' => $envelope->payload,
        ]);
    }
}
