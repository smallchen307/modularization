<?php

namespace Modules\Auth\Tests\Contract;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Modules\Auth\Actions\AnonymizeUser;
use Modules\Auth\Actions\ExportPersonalData;
use Modules\Auth\Actions\LoginUser;
use Modules\Auth\Actions\RegisterUser;
use Modules\Auth\Actions\UpdatePassword;
use Modules\Auth\Module;
use Tests\TestCase;

/**
 * Contract tests for module-auth (FR-AUTH-001..015).
 */
class AuthModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_manifest_matches_spec(): void
    {
        $m = new Module;
        $this->assertSame('module-auth', $m->code());
        $this->assertSame([], $m->dependencies());
        $this->assertContains('user.registered', $m->emits());
        $this->assertContains('user.logged_in', $m->emits());
        $this->assertContains('user.password_reset', $m->emits());
        $this->assertContains('user.profile_updated', $m->emits());
        $this->assertContains('users:view', $m->permissions());
        $this->assertContains('users:update', $m->permissions());
    }

    public function test_register_creates_user_and_emits_event(): void
    {
        Event::fake();
        $user = (new RegisterUser)->handle([
            'name' => '王小明',
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $this->assertSame('test@example.com', $user->email);
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
        Event::assertDispatched('user.registered');
    }

    public function test_login_with_correct_password_returns_token(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password123'),
        ]);

        $result = (new LoginUser)->handle('login@example.com', 'password123');

        $this->assertNotEmpty($result['token']);
        $this->assertSame($user->id, $result['user']->id);
    }

    public function test_login_with_wrong_password_increments_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'bad@example.com',
            'password' => Hash::make('password123'),
        ]);

        try {
            (new LoginUser)->handle('bad@example.com', 'wrong');
            $this->fail('expected DomainException');
        } catch (DomainException $e) {
            $this->assertSame(ErrorCodes::INVALID_CREDENTIALS, $e->errorCode);
        }

        $this->assertSame(1, $user->fresh()->failed_login_attempts);
    }

    public function test_login_with_unknown_email_also_does_dummy_hash(): void
    {
        try {
            (new \Modules\Auth\Actions\LoginUser)->handle('nobody@example.com', 'anything');
            $this->fail('expected DomainException');
        } catch (DomainException $e) {
            $this->assertSame(ErrorCodes::INVALID_CREDENTIALS, $e->errorCode);
            $this->assertSame(401, $e->httpStatus);
        }
    }

    public function test_account_locked_returns_http_403(): void
    {
        $user = User::factory()->create([
            'email' => 'locked@example.com',
            'password' => Hash::make('password123'),
            'locked_until' => now()->addMinutes(5),
        ]);

        try {
            (new \Modules\Auth\Actions\LoginUser)->handle('locked@example.com', 'password123');
            $this->fail('expected DomainException');
        } catch (DomainException $e) {
            $this->assertSame(ErrorCodes::ACCOUNT_LOCKED, $e->errorCode);
            $this->assertSame(403, $e->httpStatus);
        }
    }

    public function test_login_locks_account_after_max_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'lockme@example.com',
            'password' => Hash::make('password123'),
            'failed_login_attempts' => LoginUser::MAX_FAILED_ATTEMPTS - 1,
        ]);

        try {
            (new LoginUser)->handle('lockme@example.com', 'wrong');
        } catch (DomainException $e) {
            $this->assertSame(ErrorCodes::ACCOUNT_LOCKED, $e->errorCode);
        }

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->locked_until);
        $this->assertTrue($fresh->locked_until->isFuture());
    }

    public function test_export_requires_password_reverify(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('right'),
        ]);

        $this->expectException(DomainException::class);
        (new ExportPersonalData)->handle($user, 'wrong');
    }

    public function test_export_returns_user_and_social_accounts(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('right'),
        ]);

        $data = (new ExportPersonalData)->handle($user, 'right');
        $this->assertArrayHasKey('user', $data);
        $this->assertArrayHasKey('social_accounts', $data);
        $this->assertArrayHasKey('exported_at', $data);
    }

    public function test_anonymize_wipes_pii_and_deactivates(): void
    {
        $user = User::factory()->create([
            'email' => 'private@example.com',
            'password' => Hash::make('right'),
            'phone_raw' => '0912-345-678',
        ]);

        (new AnonymizeUser)->handle($user, 'right');

        $fresh = $user->fresh();
        $this->assertStringStartsWith('[anonymized]', $fresh->name);
        $this->assertNotSame('private@example.com', $fresh->email);
        $this->assertNull($fresh->phone_raw);
        $this->assertFalse($fresh->is_active);
        $this->assertNotNull($fresh->anonymized_at);
    }

    public function test_update_password_invalidates_all_tokens(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old'),
        ]);
        $user->createToken('t1');
        $user->createToken('t2');

        (new UpdatePassword)->handle($user, 'old', 'newpass123');

        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_api_login_endpoint_returns_standard_shape(): void
    {
        User::factory()->create([
            'email' => 'api@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'api@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['user' => ['id', 'email'], 'token']);
    }

    public function test_api_login_validation_error_matches_contract(): void
    {
        $response = $this->postJson('/api/auth/login', []);
        $response->assertStatus(422);
        $response->assertJsonStructure(['code', 'message', 'errors', 'request_id']);
        $response->assertJsonPath('code', 'VALIDATION_FAILED');
    }

    public function test_api_me_endpoint_requires_auth(): void
    {
        $response = $this->getJson('/api/auth/me');
        $response->assertStatus(401);
    }

    public function test_api_me_returns_user_when_authenticated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/auth/me');
        $response->assertOk();
        $response->assertJsonPath('user.email', $user->email);
    }

    public function test_personal_data_export_endpoint_requires_auth(): void
    {
        $response = $this->getJson('/api/users/1/export-personal-data');
        $response->assertStatus(401);
    }

    public function test_personal_data_delete_forbids_other_user(): void
    {
        $actor = User::factory()->create([
            'password' => Hash::make('pw'),
        ]);
        $victim = User::factory()->create();

        Sanctum::actingAs($actor);

        $response = $this->deleteJson("/api/users/{$victim->id}/personal-data", [
            'password_confirmation' => 'pw',
        ]);
        $response->assertStatus(403);
    }
}
