<?php

namespace Modules\I18n\Tests\Contract;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\I18n\Http\Middleware\SetLocale;
use Modules\I18n\Models\Translation;
use Modules\I18n\Module;
use Modules\I18n\Services\LocaleResolver;
use Modules\Rbac\Models\Role;
use Tests\TestCase;

/**
 * Contract tests for module-i18n (FR-I18N-001..008 + Ch.33.5 fallback).
 */
class I18nModuleTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // 1. Manifest correctness
    // ------------------------------------------------------------------

    public function test_module_manifest_is_correct(): void
    {
        $m = new Module;

        $this->assertSame('module-i18n', $m->code());
        $this->assertSame('0.1.0', $m->version());
        $this->assertSame(['module-auth'], $m->dependencies());
        $this->assertContains('translation.updated', $m->emits());
        $this->assertContains('translation.deleted', $m->emits());
        $this->assertContains('translations:view', $m->permissions());
        $this->assertContains('translations:manage', $m->permissions());
        $this->assertFalse($m->isLogOnly());
        $this->assertCount(4, $m->routes());
    }

    // ------------------------------------------------------------------
    // 2. GET public list returns {items, page, per_page, total, locale}
    // ------------------------------------------------------------------

    public function test_public_list_returns_correct_shape(): void
    {
        Translation::create([
            'locale'    => 'zh-TW',
            'namespace' => 'common',
            'key'       => 'hello',
            'value'     => '你好',
        ]);

        $response = $this->getJson('/api/translations?locale=zh-TW&namespace=common');

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('items', $data);
        $this->assertArrayHasKey('page', $data);
        $this->assertArrayHasKey('per_page', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertArrayHasKey('locale', $data);
        $this->assertSame('zh-TW', $data['locale']);
        $this->assertCount(1, $data['items']);
        $this->assertSame('hello', $data['items'][0]['key']);
        $this->assertSame('你好', $data['items'][0]['value']);
    }

    // ------------------------------------------------------------------
    // 3. Unsupported locale in GET falls back to default zh-TW
    // ------------------------------------------------------------------

    public function test_public_list_unsupported_locale_falls_back_to_default(): void
    {
        Translation::create([
            'locale'    => 'zh-TW',
            'namespace' => 'common',
            'key'       => 'welcome',
            'value'     => '歡迎',
        ]);

        // 'fr' is not in SUPPORTED_LOCALES
        $response = $this->getJson('/api/translations?locale=fr&namespace=common');

        $response->assertOk();
        $this->assertSame('zh-TW', $response->json('locale'));
        $this->assertCount(1, $response->json('items'));
    }

    // ------------------------------------------------------------------
    // 4. Manage API unauthenticated → 401
    // ------------------------------------------------------------------

    public function test_admin_store_unauthenticated_returns_401(): void
    {
        $this->postJson('/admin/translations', [])->assertStatus(401);
    }

    public function test_admin_delete_unauthenticated_returns_401(): void
    {
        $this->deleteJson('/admin/translations/1')->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 5. Authenticated but no permission → 403
    // ------------------------------------------------------------------

    public function test_admin_store_without_permission_returns_403(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/translations', [
            'locale'    => 'zh-TW',
            'namespace' => 'common',
            'key'       => 'hello',
            'value'     => '你好',
        ]);

        $response->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 6. POST creates translation and emits translation.updated
    // ------------------------------------------------------------------

    public function test_post_creates_translation_and_emits_event(): void
    {
        Event::fake();
        $user = $this->makeUserWithManagePermission();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/translations', [
            'locale'    => 'en',
            'namespace' => 'common',
            'key'       => 'hello',
            'value'     => 'Hello',
        ]);

        $response->assertOk();
        $response->assertJsonPath('item.key', 'hello');
        $response->assertJsonPath('item.locale', 'en');

        $this->assertDatabaseHas('translations', [
            'locale' => 'en',
            'key'    => 'hello',
            'value'  => 'Hello',
        ]);

        Event::assertDispatched('translation.updated', function ($event, $payloads) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['action'] ?? '') === 'created';
        });
    }

    // ------------------------------------------------------------------
    // 7. POST with missing required field → 422 VALIDATION_FAILED
    // ------------------------------------------------------------------

    public function test_post_missing_key_returns_422(): void
    {
        $user = $this->makeUserWithManagePermission();
        Sanctum::actingAs($user);

        $response = $this->postJson('/admin/translations', [
            'locale' => 'zh-TW',
            'value'  => '你好',
            // 'key' intentionally omitted
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    // ------------------------------------------------------------------
    // 8. PUT emits event only when dirty
    // ------------------------------------------------------------------

    public function test_put_emits_event_only_when_dirty(): void
    {
        $user = $this->makeUserWithManagePermission();
        Sanctum::actingAs($user);

        // Create first
        $res = $this->postJson('/admin/translations', [
            'locale'    => 'zh-TW',
            'namespace' => 'common',
            'key'       => 'greet',
            'value'     => '嗨',
        ]);
        $id = $res->json('item.id');

        // Update with identical data — should NOT emit
        Event::fake();
        $this->putJson("/admin/translations/{$id}", [
            'locale'    => 'zh-TW',
            'namespace' => 'common',
            'key'       => 'greet',
            'value'     => '嗨',
        ]);
        Event::assertNotDispatched('translation.updated');

        // Update with changed value — SHOULD emit
        Event::fake();
        $this->putJson("/admin/translations/{$id}", [
            'locale'    => 'zh-TW',
            'namespace' => 'common',
            'key'       => 'greet',
            'value'     => '你好',
        ]);
        Event::assertDispatched('translation.updated');
    }

    // ------------------------------------------------------------------
    // 9. DELETE emits translation.deleted and removes the row
    // ------------------------------------------------------------------

    public function test_delete_emits_event_and_removes_row(): void
    {
        Event::fake();
        $user = $this->makeUserWithManagePermission();
        Sanctum::actingAs($user);

        $translation = Translation::create([
            'locale'    => 'en',
            'namespace' => 'common',
            'key'       => 'bye',
            'value'     => 'Goodbye',
        ]);

        $response = $this->deleteJson("/admin/translations/{$translation->id}");

        $response->assertOk();
        $response->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);

        Event::assertDispatched('translation.deleted', function ($event, $payloads) use ($translation) {
            $payload = $payloads[0]->payload ?? [];
            return ($payload['translation_id'] ?? null) === $translation->id;
        });
    }

    // ------------------------------------------------------------------
    // 10. LocaleResolver fallback chains (3 scenarios — Ch.33.5)
    // ------------------------------------------------------------------

    public function test_locale_resolver_fallback_chains(): void
    {
        $resolver = new LocaleResolver;

        // zh-TW → full chain
        $this->assertSame(['zh-TW', 'zh-CN', 'en'], $resolver->resolve('zh-TW'));

        // zh-CN → tail of chain
        $this->assertSame(['zh-CN', 'en'], $resolver->resolve('zh-CN'));

        // en → only en
        $this->assertSame(['en'], $resolver->resolve('en'));
    }

    // ------------------------------------------------------------------
    // 11. LocaleResolver — unsupported locale uses default chain
    // ------------------------------------------------------------------

    public function test_locale_resolver_unsupported_falls_back_to_default_chain(): void
    {
        $resolver = new LocaleResolver;

        $this->assertSame(['zh-TW', 'zh-CN', 'en'], $resolver->resolve('fr'));
        $this->assertSame(['zh-TW', 'zh-CN', 'en'], $resolver->resolve('ja'));
    }

    // ------------------------------------------------------------------
    // 12. SetLocale middleware resolves locale from URL prefix
    // ------------------------------------------------------------------

    public function test_set_locale_middleware_reads_url_prefix(): void
    {
        // Register a test route guarded by the middleware
        \Illuminate\Support\Facades\Route::middleware(SetLocale::class)
            ->get('/en/test-locale', function () {
                return response()->json(['locale' => app()->getLocale()]);
            });

        $response = $this->getJson('/en/test-locale');

        $response->assertOk();
        $this->assertSame('en', $response->json('locale'));
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    private function makeUserWithManagePermission(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'I18n Manager', 'slug' => 'i18n_manager']);
        $role->permissions()->create(['permission_key' => 'translations:manage']);
        $user->roles()->attach($role->id);

        return $user->fresh();
    }
}
