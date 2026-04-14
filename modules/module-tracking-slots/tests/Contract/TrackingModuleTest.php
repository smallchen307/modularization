<?php

namespace Modules\Tracking\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Rbac\Models\Role;
use Modules\Tracking\Models\TrackingSlot;
use Modules\Tracking\Module;
use Tests\TestCase;

/**
 * Contract tests for module-tracking-slots (FR-TRACK-001..007).
 */
class TrackingModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-tracking-slots', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertSame(['module-auth'], $m->dependencies());
        $this->assertContains('tracking_slot.updated', $m->emits());
        $this->assertContains('tracking_slot.deleted', $m->emits());
        $this->assertContains('tracking:view', $m->permissions());
        $this->assertContains('tracking:manage', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(6, $m->routes());
    }

    // ------------------------------------------------------------------
    // 2. Public list returns active-only slots
    // ------------------------------------------------------------------

    public function test_public_list_returns_active_slots_only(): void
    {
        TrackingSlot::create(['name' => 'GA4', 'slot' => 'head-top', 'code' => '<script>ga</script>', 'is_active' => true,  'sort' => 0]);
        TrackingSlot::create(['name' => 'FB',  'slot' => 'body-top', 'code' => '<script>fb</script>',  'is_active' => false, 'sort' => 1]);

        $response = $this->getJson('/api/tracking-slots');

        $response->assertOk();
        $data = $response->json("items");
        $this->assertCount(1, $data);
        $this->assertSame('GA4', $data[0]['name']);
    }

    // ------------------------------------------------------------------
    // 3. Manage API — unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_admin_list_unauthenticated_returns_401(): void
    {
        $this->getJson('/admin/tracking-slots')->assertStatus(401);
    }

    public function test_admin_store_unauthenticated_returns_401(): void
    {
        $this->postJson('/admin/tracking-slots', [])->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 4. Manage API — authenticated but no permission → 403
    // ------------------------------------------------------------------

    public function test_admin_store_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/tracking-slots', [
            'name' => 'GA4',
            'slot' => 'head-top',
            'code' => '<script></script>',
        ]);

        $response->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 5. POST create: valid slot enum + event emitted
    // ------------------------------------------------------------------

    public function test_post_creates_slot_and_emits_event(): void
    {
        Event::fake();
        $user = $this->makeUserWithManagePermission();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/tracking-slots', [
            'name' => 'GA4 Head Top',
            'slot' => 'head-top',
            'code' => "<!-- Google Analytics -->\n<script>gtag('js');</script>",
        ]);

        $response->assertOk();
        $response->assertJsonPath("item.name", 'GA4 Head Top');
        $response->assertJsonPath('item.slot', 'head-top');

        $this->assertDatabaseHas('tracking_slots', [
            'name' => 'GA4 Head Top',
            'slot' => 'head-top',
        ]);

        Event::assertDispatched('tracking_slot.updated', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['action'] ?? '') === 'created';
        });
    }

    // ------------------------------------------------------------------
    // 6. POST with invalid slot value → 422 VALIDATION_FAILED
    // ------------------------------------------------------------------

    public function test_post_invalid_slot_returns_422(): void
    {
        $user = $this->makeUserWithManagePermission();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/tracking-slots', [
            'name' => 'Bad Slot',
            'slot' => 'head_top',   // underscore — not allowed
            'code' => '<script></script>',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    // ------------------------------------------------------------------
    // 7. PUT — dirty emits event; identical payload does not
    // ------------------------------------------------------------------

    public function test_put_emits_event_only_when_dirty(): void
    {
        $user = $this->makeUserWithManagePermission();
        Sanctum::actingAs($user);

        // Create first
        $res  = $this->postJson('/admin/tracking-slots', [
            'name' => 'GTM',
            'slot' => 'head-bottom',
            'code' => '<script>gtm</script>',
        ]);
        $id = $res->json('item.id');

        // Update with identical data — should NOT emit
        Event::fake();
        $this->putJson("/admin/tracking-slots/{$id}", [
            'name' => 'GTM',
            'slot' => 'head-bottom',
            'code' => '<script>gtm</script>',
        ]);
        Event::assertNotDispatched('tracking_slot.updated');

        // Update with changed name — SHOULD emit
        Event::fake();
        $this->putJson("/admin/tracking-slots/{$id}", [
            'name' => 'GTM v2',
            'slot' => 'head-bottom',
            'code' => '<script>gtm</script>',
        ]);
        Event::assertDispatched('tracking_slot.updated');
    }

    // ------------------------------------------------------------------
    // 8. DELETE emits tracking_slot.deleted + row removed
    // ------------------------------------------------------------------

    public function test_delete_emits_event_and_removes_row(): void
    {
        Event::fake();
        $user = $this->makeUserWithManagePermission();
        Sanctum::actingAs($user);

        $slot = TrackingSlot::create([
            'name'      => 'Pixel',
            'slot'      => 'body-bottom',
            'code'      => '<script>fbq</script>',
            'is_active' => true,
            'sort'      => 0,
        ]);

        $response = $this->deleteJson("/admin/tracking-slots/{$slot->id}");

        $response->assertOk();
        $response->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('tracking_slots', ['id' => $slot->id]);

        Event::assertDispatched('tracking_slot.deleted', function ($event, $payloads) use ($slot) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['tracking_slot_id'] ?? null) === $slot->id;
        });
    }

    // ------------------------------------------------------------------
    // 9. Public list ordered by sort asc, id asc
    // ------------------------------------------------------------------

    public function test_public_list_ordered_by_sort_then_id(): void
    {
        TrackingSlot::create(['name' => 'C', 'slot' => 'body-bottom', 'code' => 'c', 'is_active' => true, 'sort' => 2]);
        TrackingSlot::create(['name' => 'A', 'slot' => 'head-top',    'code' => 'a', 'is_active' => true, 'sort' => 0]);
        TrackingSlot::create(['name' => 'B', 'slot' => 'head-bottom', 'code' => 'b', 'is_active' => true, 'sort' => 1]);

        $response = $this->getJson('/api/tracking-slots');

        $response->assertOk();
        $names = collect($response->json("items"))->pluck('name')->all();
        $this->assertSame(['A', 'B', 'C'], $names);
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    private function makeUserWithManagePermission(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'Tracking Manager', 'slug' => 'tracking_manager']);
        $role->permissions()->create(['permission_key' => 'tracking:manage']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
