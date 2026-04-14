<?php

namespace Modules\Booking\Services;

use Carbon\Carbon;
use Modules\Booking\Models\Booking;
use Modules\Booking\Models\Provider;
use Modules\Booking\Models\ProviderHoliday;
use Modules\Booking\Models\ProviderSchedule;
use Modules\Booking\Models\Service;

/**
 * Builds discrete slots for a given service+provider+date by intersecting
 * the provider's weekday schedule with existing bookings plus buffers.
 */
class AvailabilityCalculator
{
    /**
     * @return array<int, array{start:string, end:string, available:bool}>
     */
    public function slotsFor(Service $service, ?Provider $provider, Carbon $date): array
    {
        $day = (int) $date->dayOfWeek;
        $duration = (int) $service->duration_minutes;
        $bufBefore = (int) $service->buffer_before_minutes;
        $bufAfter = (int) $service->buffer_after_minutes;

        if ($provider) {
            if (ProviderHoliday::where('provider_id', $provider->id)
                ->whereDate('date', $date->toDateString())
                ->exists()) {
                return [];
            }
            $schedules = ProviderSchedule::where('provider_id', $provider->id)
                ->where('day_of_week', $day)
                ->where('is_available', true)
                ->get();
        } else {
            // Service without dedicated provider: assume 09:00–18:00.
            $schedules = collect([
                (object) ['start_time' => '09:00:00', 'end_time' => '18:00:00'],
            ]);
        }

        $slots = [];
        foreach ($schedules as $sched) {
            $start = $date->copy()->setTimeFromTimeString($sched->start_time);
            $end = $date->copy()->setTimeFromTimeString($sched->end_time);

            $cursor = $start->copy();
            while ($cursor->copy()->addMinutes($duration)->lte($end)) {
                $slotStart = $cursor->copy();
                $slotEnd = $cursor->copy()->addMinutes($duration);

                $available = $this->slotAvailable($service, $provider, $slotStart, $slotEnd, $bufBefore, $bufAfter);

                $slots[] = [
                    'start' => $slotStart->toIso8601String(),
                    'end' => $slotEnd->toIso8601String(),
                    'available' => $available,
                ];

                $cursor->addMinutes($duration);
            }
        }

        return $slots;
    }

    public function slotAvailable(Service $service, ?Provider $provider, Carbon $start, Carbon $end, int $bufBefore, int $bufAfter): bool
    {
        $query = Booking::query()
            ->whereNotIn('status', [Booking::S_CANCELLED, Booking::S_NO_SHOW])
            ->where('slot_end', '>', $start->copy()->subMinutes($bufBefore))
            ->where('slot_start', '<', $end->copy()->addMinutes($bufAfter));

        if ($provider) {
            // Named-provider booking is strictly single-threaded on that
            // staff member regardless of service.max_capacity. Ch.7.17
            // forbids overlap for the same provider.
            return $query->where('provider_id', $provider->id)->count() === 0;
        }

        // No provider specified: aggregate across service, respecting capacity.
        return $query->where('service_id', $service->id)->count() < (int) $service->max_capacity;
    }
}
