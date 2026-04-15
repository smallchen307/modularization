<?php

namespace Demos\DemoFBooking\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Booking\Models\Provider;
use Modules\Booking\Models\ProviderSchedule;
use Modules\Booking\Models\Service;
use Tests\TestCase;

/**
 * Demo F (spec Ch.14.6): Booking.
 * DoD: 選時段 → 預約成功 → 下一個人無法再選該時段。
 */
class DemoFE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_locks_slot_for_next_customer(): void
    {
        $service = Service::create([
            'name' => 'Haircut', 'slug' => 'haircut',
            'duration_minutes' => 60, 'buffer_before_minutes' => 0,
            'buffer_after_minutes' => 0, 'price' => 800,
            'max_capacity' => 1, 'is_active' => true, 'sort' => 0,
        ]);
        $provider = Provider::create(['name' => 'Alice', 'is_active' => true]);
        for ($d = 0; $d < 7; $d++) {
            ProviderSchedule::create([
                'provider_id' => $provider->id,
                'day_of_week' => $d,
                'start_time' => '09:00:00', 'end_time' => '18:00:00',
                'is_available' => true,
            ]);
        }

        $slot = now()->addDay()->setTime(10, 0);
        $first = [
            'service_id' => $service->id,
            'provider_id' => $provider->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'First',
            'contact_phone' => '0911111111',
        ];

        $this->postJson('/api/bookings', $first)
            ->assertOk()
            ->assertJsonStructure(['booking_id', 'booking_code', 'status']);

        // Next customer on the same slot — must be blocked
        $this->postJson('/api/bookings', array_merge($first, [
            'contact_name' => 'Second',
            'contact_phone' => '0922222222',
        ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'TIME_SLOT_UNAVAILABLE');
    }
}
