<?php

namespace Modules\Seo\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Rbac\Models\Role;
use Modules\Seo\Models\SeoMeta;
use Modules\Seo\Module;
use Tests\TestCase;

/**
 * Contract tests for module-seo-basic (FR-SEO-001..007).
 */
class SeoModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-seo-basic', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertSame(['module-auth'], $m->dependencies());
        $this->assertSame(['module-file-upload'], $m->optionalDependencies());
        $this->assertContains('seo.updated', $m->emits());
        $this->assertContains('seo:view', $m->permissions());
        $this->assertContains('seo:update', $m->permissions());
        $this->assertFalse($m->isLogOnly());
    }

    // ------------------------------------------------------------------
    // 2. GET public — anonymous can read an existing record
    // ------------------------------------------------------------------

    public function test_get_seo_is_publicly_accessible(): void
    {
        SeoMeta::create([
            'route_key'   => 'home',
            'locale'      => 'default',
            'title'       => 'Home Title',
            'description' => 'Home description',
        ]);

        $response = $this->getJson('/api/seo/home');

        $response->assertOk();
        $response->assertJsonPath('route_key', 'home');
        $response->assertJsonPath('title', 'Home Title');
    }

    // ------------------------------------------------------------------
    // 3. GET non-existent route key → 404 RESOURCE_NOT_FOUND
    // ------------------------------------------------------------------

    public function test_get_nonexistent_route_key_returns_404(): void
    {
        $response = $this->getJson('/api/seo/does-not-exist');

        $response->assertStatus(404);
        $response->assertJsonPath('code', 'RESOURCE_NOT_FOUND');
    }

    // ------------------------------------------------------------------
    // 4. PUT unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_put_unauthenticated_returns_401(): void
    {
        $response = $this->putJson('/api/seo/home', [
            'title' => 'Hello',
        ]);

        $response->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 5. PUT without seo:update permission → 403
    // ------------------------------------------------------------------

    public function test_put_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/seo/home', [
            'title' => 'Hello',
        ]);

        $response->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 6. PUT create new: success, persisted, seo.updated emitted
    // ------------------------------------------------------------------

    public function test_put_creates_new_record_and_emits_event(): void
    {
        Event::fake();
        $user = $this->makeUserWithSeoPermission();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/seo/about', [
            'title'       => 'About Us',
            'description' => 'Learn about us.',
            'locale'      => 'default',
        ]);

        $response->assertOk();
        $response->assertJsonPath('route_key', 'about');
        $response->assertJsonPath('title', 'About Us');

        $this->assertDatabaseHas('seo_meta', [
            'route_key' => 'about',
            'title'     => 'About Us',
        ]);

        Event::assertDispatched('seo.updated', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['route_key'] ?? '') === 'about'
                && ($payload['action'] ?? '') === 'created';
        });
    }

    // ------------------------------------------------------------------
    // 7. PUT update existing: dirty triggers emit, no-op skips emit
    // ------------------------------------------------------------------

    public function test_put_update_emits_only_when_dirty(): void
    {
        $user = $this->makeUserWithSeoPermission();
        Sanctum::actingAs($user);

        // First write — creates record
        $this->putJson('/api/seo/contact', ['title' => 'Contact']);

        // Second identical write — should NOT emit
        Event::fake();
        $this->putJson('/api/seo/contact', ['title' => 'Contact']);
        Event::assertNotDispatched('seo.updated');

        // Third write with changed title — SHOULD emit
        Event::fake();
        $this->putJson('/api/seo/contact', ['title' => 'Contact Us']);
        Event::assertDispatched('seo.updated');
    }

    // ------------------------------------------------------------------
    // 8. PUT validation failure: missing title → 422 VALIDATION_FAILED
    // ------------------------------------------------------------------

    public function test_put_without_title_returns_422(): void
    {
        $user = $this->makeUserWithSeoPermission();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/seo/about', [
            'description' => 'No title supplied',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    // ------------------------------------------------------------------
    // 9. GET with ?locale=zh-TW returns locale-specific record
    // ------------------------------------------------------------------

    public function test_get_with_locale_returns_locale_specific_record(): void
    {
        SeoMeta::create(['route_key' => 'home', 'locale' => 'default',    'title' => 'Home EN']);
        SeoMeta::create(['route_key' => 'home', 'locale' => 'zh-TW', 'title' => 'Home 中文']);

        $response = $this->getJson('/api/seo/home?locale=zh-TW');

        $response->assertOk();
        $response->assertJsonPath('locale', 'zh-TW');
        $response->assertJsonPath('title', 'Home 中文');
    }

    // ------------------------------------------------------------------
    // 10. PUT canonical_url invalid format → 422
    // ------------------------------------------------------------------

    public function test_put_invalid_canonical_url_returns_422(): void
    {
        $user = $this->makeUserWithSeoPermission();
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/seo/about', [
            'title'         => 'About',
            'canonical_url' => 'not-a-url',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function makeUserWithSeoPermission(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'SEO Editor', 'slug' => 'seo_editor']);
        $role->permissions()->create(['permission_key' => 'seo:update']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
