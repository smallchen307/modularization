<?php

namespace Demos\DemoDMemberPortal\Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Demo D (spec Ch.14.4): Member Portal.
 * DoD: 註冊 → 登入 → 改姓名 → 改密碼 → 重登。
 */
class DemoDE2ETest extends TestCase
{
    use RefreshDatabase;

    public function test_register_login_profile_password_flow(): void
    {
        // Register
        $this->postJson('/api/auth/register', [
            'name' => 'Member',
            'email' => 'member@example.com',
            'password' => 'SecretPass1!',
            'password_confirmation' => 'SecretPass1!',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'member@example.com']);

        // Login
        $login = $this->postJson('/api/auth/login', [
            'email' => 'member@example.com',
            'password' => 'SecretPass1!',
        ])->assertSuccessful()->json();

        $token = $login['token'] ?? $login['access_token'] ?? null;
        $this->assertNotNull($token);

        $auth = ['Authorization' => 'Bearer '.$token];

        // /me
        $this->getJson('/api/auth/me', $auth)->assertSuccessful();

        // Update profile (name)
        $this->putJson('/api/auth/profile', ['name' => 'Member New'], $auth)->assertSuccessful();
        $this->assertSame('Member New', User::where('email', 'member@example.com')->first()->name);

        // Change password
        $this->putJson('/api/auth/password', [
            'current_password' => 'SecretPass1!',
            'password' => 'NewPass2@',
            'password_confirmation' => 'NewPass2@',
        ], $auth)->assertSuccessful();

        // Re-login with new password
        $this->postJson('/api/auth/login', [
            'email' => 'member@example.com',
            'password' => 'NewPass2@',
        ])->assertSuccessful();
    }
}
