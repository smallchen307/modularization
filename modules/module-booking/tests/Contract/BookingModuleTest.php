<?php

namespace Modules\Booking\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Booking\Actions\CancelBooking;
use Modules\Booking\Actions\CreateBooking;
use Modules\Booking\Actions\TransitionBooking;
use Modules\Booking\Models\Booking;
use Modules\Booking\Models\Provider;
use Modules\Booking\Models\ProviderSchedule;
use Modules\Booking\Models\Service;
use Modules\Booking\Module;
use Modules\Booking\Services\AvailabilityCalculator;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

class BookingModuleTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private Provider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = Service::create([
            'name' => 'Haircut', 'slug' => 'haircut',
            'duration_minutes' => 60, 'buffer_before_minutes' => 0,
            'buffer_after_minutes' => 15, 'price' => 800,
            'max_capacity' => 1, 'is_active' => true, 'sort' => 0,
        ]);

        $this->provider = Provider::create([
            'name' => 'Alice', 'is_active' => true,
        ]);

        // Weekday 09:00-18:00 schedule for every day.
        for ($d = 0; $d < 7; $d++) {
            ProviderSchedule::create([
                'provider_id' => $this->provider->id,
                'day_of_week' => $d,
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'is_available' => true,
            ]);
        }
    }

    public function test_module_manifest(): void
    {
        $m = new Module;
        $this->assertSame('module-booking', $m->code());
        $this->assertContains('booking.created', $m->emits());
        $this->assertContains('booking.cancelled', $m->emits());
    }

    public function test_availability_calculator_produces_slots(): void
    {
        $date = now()->addDay()->startOfDay();
        $slots = (new AvailabilityCalculator)->slotsFor($this->service, $this->provider, $date);
        $this->assertNotEmpty($slots);
        $this->assertArrayHasKey('available', $slots[0]);
    }

    public function test_create_booking_happy_path(): void
    {
        Event::fake();
        $slot = now()->addDay()->setTime(10, 0);

        $booking = (new CreateBooking(new AvailabilityCalculator))->handle([
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'Bob',
            'contact_phone' => '0912',
        ], null);

        $this->assertSame(Booking::S_PENDING, $booking->status);
        Event::assertDispatched('booking.created');
    }

    public function test_create_booking_rejects_past_slot(): void
    {
        $slot = now()->subDay()->setTime(10, 0);
        $this->expectExceptionMessage('past slot');
        (new CreateBooking(new AvailabilityCalculator))->handle([
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'Bob',
            'contact_phone' => '0912',
        ], null);
    }

    public function test_create_booking_rejects_double_booking(): void
    {
        $slot = now()->addDay()->setTime(10, 0);
        $input = [
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'A',
            'contact_phone' => '09',
        ];
        (new CreateBooking(new AvailabilityCalculator))->handle($input, null);

        $this->expectExceptionMessage('not available');
        (new CreateBooking(new AvailabilityCalculator))->handle($input, null);
    }

    public function test_create_booking_rejects_mid_overlap(): void
    {
        $baseSlot = now()->addDay()->setTime(10, 0);
        (new CreateBooking(new AvailabilityCalculator))->handle([
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $baseSlot->toIso8601String(),
            'contact_name' => 'A', 'contact_phone' => '09',
        ], null);

        // Existing occupies 10:00-11:00. Attempting 10:30-11:30 overlaps.
        $this->expectExceptionMessage('not available');
        (new CreateBooking(new AvailabilityCalculator))->handle([
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $baseSlot->copy()->setTime(10, 30)->toIso8601String(),
            'contact_name' => 'B', 'contact_phone' => '09',
        ], null);
    }

    public function test_max_capacity_allows_multiple_concurrent_without_provider(): void
    {
        // Capacity sharing only applies when no specific provider is assigned —
        // Ch.7.17 requires same-provider overlap rejection regardless of capacity.
        $this->service->update(['max_capacity' => 2]);
        $slot = now()->addDay()->setTime(10, 0);

        $b1 = (new CreateBooking(new AvailabilityCalculator))->handle([
            'service_id' => $this->service->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'A', 'contact_phone' => '09',
        ], null);

        $b2 = (new CreateBooking(new AvailabilityCalculator))->handle([
            'service_id' => $this->service->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'B', 'contact_phone' => '09',
        ], null);

        $this->assertNotSame($b1->id, $b2->id);
    }

    public function test_named_provider_is_single_threaded_regardless_of_capacity(): void
    {
        $this->service->update(['max_capacity' => 5]);
        $slot = now()->addDay()->setTime(10, 0);
        $input = [
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'A', 'contact_phone' => '09',
        ];

        (new CreateBooking(new AvailabilityCalculator))->handle($input, null);

        $this->expectExceptionMessage('not available');
        (new CreateBooking(new AvailabilityCalculator))->handle($input, null);
    }

    public function test_cancel_booking_as_owner_within_policy(): void
    {
        Event::fake();
        $user = User::factory()->create();
        $slot = now()->addDays(3)->setTime(10, 0);
        $booking = (new CreateBooking(new AvailabilityCalculator))->handle([
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'A', 'contact_phone' => '09',
        ], $user->id);

        $cancelled = (new CancelBooking)->handle($booking, 'changed mind');
        $this->assertSame(Booking::S_CANCELLED, $cancelled->status);
        Event::assertDispatched('booking.cancelled');
    }

    public function test_cancel_booking_rejects_outside_policy_window(): void
    {
        $slot = now()->addHours(2)->addMinutes(30); // under 24h
        $booking = Booking::create([
            'code' => 'BK'.uniqid(), 'service_id' => $this->service->id,
            'provider_id' => $this->provider->id, 'status' => Booking::S_CONFIRMED,
            'slot_start' => $slot, 'slot_end' => $slot->copy()->addMinutes(60),
            'contact_name' => 'A', 'contact_phone' => '09',
        ]);

        $this->expectExceptionMessage('window closed');
        (new CancelBooking)->handle($booking, 'late');
    }

    public function test_transition_state_machine(): void
    {
        $booking = Booking::create([
            'code' => 'BK'.uniqid(), 'service_id' => $this->service->id,
            'provider_id' => $this->provider->id, 'status' => Booking::S_PENDING,
            'slot_start' => now()->addDay(), 'slot_end' => now()->addDay()->addHour(),
            'contact_name' => 'A', 'contact_phone' => '09',
        ]);

        $confirmed = (new TransitionBooking)->handle($booking, Booking::S_CONFIRMED);
        $this->assertSame(Booking::S_CONFIRMED, $confirmed->status);

        $this->expectExceptionMessage('not allowed');
        (new TransitionBooking)->handle($confirmed, Booking::S_COMPLETED);
    }

    public function test_api_services_public(): void
    {
        $this->getJson('/api/services')
            ->assertOk()
            ->assertJsonStructure(['items', 'page', 'per_page', 'total']);
    }

    public function test_api_availability_returns_slots(): void
    {
        $response = $this->getJson('/api/availability?service_id='.$this->service->id
            .'&provider_id='.$this->provider->id
            .'&date='.now()->addDay()->toDateString());
        $response->assertOk()->assertJsonStructure(['slots']);
    }

    public function test_api_create_booking_without_auth(): void
    {
        $slot = now()->addDay()->setTime(10, 0);
        $response = $this->postJson('/api/bookings', [
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'Guest', 'contact_phone' => '0911',
        ]);
        $response->assertOk();
        $response->assertJsonStructure(['booking_id', 'booking_code', 'status']);
    }

    public function test_api_create_booking_rejects_taken_slot(): void
    {
        $slot = now()->addDay()->setTime(10, 0);
        $first = [
            'service_id' => $this->service->id,
            'provider_id' => $this->provider->id,
            'slot_start' => $slot->toIso8601String(),
            'contact_name' => 'A', 'contact_phone' => '09',
        ];
        $this->postJson('/api/bookings', $first)->assertOk();
        $this->postJson('/api/bookings', $first)
            ->assertStatus(409)
            ->assertJsonPath('code', 'TIME_SLOT_UNAVAILABLE');
    }

    public function test_admin_list_requires_permission(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/admin/bookings')->assertStatus(403);
    }

    public function test_admin_confirm_requires_approve_permission(): void
    {
        $booking = Booking::create([
            'code' => 'BK'.uniqid(), 'service_id' => $this->service->id,
            'provider_id' => $this->provider->id, 'status' => Booking::S_PENDING,
            'slot_start' => now()->addDay(), 'slot_end' => now()->addDay()->addHour(),
            'contact_name' => 'A', 'contact_phone' => '09',
        ]);

        Sanctum::actingAs($this->userWithPermissions(['bookings:approve']));
        $this->postJson("/admin/bookings/{$booking->id}/confirm")
            ->assertOk()
            ->assertJsonPath('item.status', Booking::S_CONFIRMED);
    }

    private function userWithPermissions(array $perms): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'r', 'slug' => 'r_'.uniqid()]);
        foreach ($perms as $p) {
            $role->permissions()->create(['permission_key' => $p]);
        }
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
