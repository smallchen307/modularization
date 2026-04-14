<?php

namespace Modules\Booking\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Booking\Models\Booking;
use Modules\Booking\Models\Provider;
use Modules\Booking\Models\Service;
use Modules\Booking\Services\AvailabilityCalculator;

class CreateBooking
{
    public function __construct(private readonly AvailabilityCalculator $calc) {}

    /**
     * @param  array{
     *   service_id:int, provider_id?:?int, slot_start:string,
     *   contact_name:string, contact_phone:string, contact_email?:string, note?:string
     * } $input
     */
    public function handle(array $input, ?int $userId): Booking
    {
        return DB::transaction(function () use ($input, $userId) {
            $service = Service::where('is_active', true)->find($input['service_id']);
            if (! $service) {
                throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, 'Service not found', 404);
            }

            $provider = null;
            if (! empty($input['provider_id'])) {
                $provider = Provider::where('is_active', true)->find($input['provider_id']);
                if (! $provider) {
                    throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, 'Provider not found', 404);
                }
            }

            $start = Carbon::parse($input['slot_start']);
            $end = $start->copy()->addMinutes((int) $service->duration_minutes);

            if ($start->isPast()) {
                // Ch.33.1 defines BOOKING_WINDOW_CLOSED as 403 (forbidden).
                throw new DomainException(ErrorCodes::BOOKING_WINDOW_CLOSED, 'Cannot book a past slot', 403);
            }

            if (! $this->calc->slotAvailable(
                $service, $provider, $start, $end,
                (int) $service->buffer_before_minutes,
                (int) $service->buffer_after_minutes,
            )) {
                throw new DomainException(ErrorCodes::TIME_SLOT_UNAVAILABLE, 'Requested slot is not available', 409);
            }

            // Defensive DB-level overlap check to close the window between
            // slotAvailable() and the row insert under high concurrency.
            // Named-provider path is strictly single-threaded; service-only
            // path obeys max_capacity.
            $overlapCount = Booking::query()
                ->whereNotIn('status', [Booking::S_CANCELLED, Booking::S_NO_SHOW])
                ->when($provider, fn ($q) => $q->where('provider_id', $provider->id))
                ->when(! $provider, fn ($q) => $q->where('service_id', $service->id))
                ->where('slot_end', '>', $start)
                ->where('slot_start', '<', $end)
                ->lockForUpdate()
                ->count();

            $capacity = $provider ? 1 : (int) $service->max_capacity;
            if ($overlapCount >= $capacity) {
                throw new DomainException(ErrorCodes::TIME_SLOT_UNAVAILABLE, 'Slot just filled up', 409);
            }

            $booking = Booking::create([
                'code' => 'BK'.strtoupper(Str::random(10)),
                'service_id' => $service->id,
                'provider_id' => $provider?->id,
                'user_id' => $userId,
                'status' => Booking::S_PENDING,
                'slot_start' => $start,
                'slot_end' => $end,
                'contact_name' => $input['contact_name'],
                'contact_phone' => $input['contact_phone'],
                'contact_email' => $input['contact_email'] ?? null,
                'note' => $input['note'] ?? null,
            ]);

            EventBus::emit('booking.created', [
                'booking_id' => $booking->id,
                'booking_code' => $booking->code,
                'service_id' => $service->id,
                'provider_id' => $provider?->id,
                'user_id' => $userId,
            ]);

            return $booking;
        });
    }
}
