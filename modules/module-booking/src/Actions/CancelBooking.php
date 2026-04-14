<?php

namespace Modules\Booking\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Modules\Booking\Models\Booking;
use Modules\Booking\Models\BookingPolicy;

class CancelBooking
{
    public function handle(Booking $booking, ?string $reason, bool $asAdmin = false): Booking
    {
        if (in_array($booking->status, [Booking::S_CANCELLED, Booking::S_COMPLETED, Booking::S_NO_SHOW], true)) {
            throw new DomainException(
                'invalid_transition',
                "Cannot cancel booking in status {$booking->status}",
                409,
            );
        }

        if (! $asAdmin) {
            $policy = BookingPolicy::default();
            $cutoff = $booking->slot_start->copy()->subHours($policy->cancel_before_hours);
            if (now()->greaterThan($cutoff)) {
                throw new DomainException(
                    ErrorCodes::BOOKING_WINDOW_CLOSED,
                    "Cancellation window closed ({$policy->cancel_before_hours}h prior)",
                    409,
                );
            }
        }

        $booking->update([
            'status' => Booking::S_CANCELLED,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        EventBus::emit('booking.cancelled', [
            'booking_id' => $booking->id,
            'booking_code' => $booking->code,
            'reason' => $reason,
        ]);

        return $booking->fresh();
    }
}
