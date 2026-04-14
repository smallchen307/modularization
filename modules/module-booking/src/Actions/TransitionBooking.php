<?php

namespace Modules\Booking\Actions;

use App\Core\DomainException;
use App\Core\EventBus;
use Modules\Booking\Models\Booking;

/**
 * Ch.23.2 booking state machine. Cancellation goes through CancelBooking
 * because it has policy-window checks; other transitions use this action.
 */
class TransitionBooking
{
    /**
     * Ch.23.2 full transition map. Cancellation goes through CancelBooking
     * because the policy-window check needs role awareness, but the map
     * here documents the machine completely.
     */
    private const ALLOWED = [
        Booking::S_PENDING => [Booking::S_CONFIRMED, Booking::S_CANCELLED],
        Booking::S_CONFIRMED => [Booking::S_CHECKED_IN, Booking::S_CANCELLED, Booking::S_NO_SHOW],
        Booking::S_CHECKED_IN => [Booking::S_COMPLETED],
    ];

    public function handle(Booking $booking, string $to): Booking
    {
        $legal = self::ALLOWED[$booking->status] ?? [];
        if (! in_array($to, $legal, true)) {
            throw new DomainException(
                'invalid_transition',
                "Booking {$booking->status} -> {$to} not allowed",
                409,
            );
        }

        $booking->update(['status' => $to]);

        $event = match ($to) {
            Booking::S_CONFIRMED => 'booking.confirmed',
            Booking::S_COMPLETED => 'booking.completed',
            Booking::S_NO_SHOW => 'booking.no_show',
            default => null,
        };
        if ($event) {
            EventBus::emit($event, ['booking_id' => $booking->id, 'booking_code' => $booking->code]);
        }

        return $booking->fresh();
    }
}
