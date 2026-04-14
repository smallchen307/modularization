<?php

namespace Modules\Auth\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class LoginUser
{
    /** FR-AUTH-012: lock account after N failed attempts. */
    public const MAX_FAILED_ATTEMPTS = 10;

    public const LOCK_MINUTES = 30;

    /**
     * Pre-computed valid bcrypt hash of a random string, used to normalize
     * timing between known-user and unknown-user login paths (FR-AUTH-011).
     * The plaintext that matches this hash is irrelevant — Hash::check will
     * always return false against user-supplied passwords.
     */
    private const DUMMY_HASH = '$2y$10$wH8QwmP6Ke.VIkHqoU7v9e7h6cPZkYH3l4nRlNZaB3Xk8Yq5z0vVW';

    /**
     * @return array{user: User, token: string}
     */
    public function handle(string $email, string $password): array
    {
        /** @var User|null $user */
        $user = User::query()
            ->whereNull('anonymized_at')
            ->where('email', strtolower($email))
            ->first();

        // Always perform a hash check to normalize timing.
        $hashToCheck = $user?->password ?? self::DUMMY_HASH;
        $passwordMatches = Hash::check($password, $hashToCheck);

        if (! $user) {
            throw new DomainException(ErrorCodes::INVALID_CREDENTIALS, '帳號或密碼錯誤', 401);
        }

        if ($user->locked_until && Carbon::parse($user->locked_until)->isFuture()) {
            throw new DomainException(ErrorCodes::ACCOUNT_LOCKED, '帳號已被鎖定，請稍後再試', 403);
        }

        if (! $user->is_active) {
            throw new DomainException(ErrorCodes::ACCOUNT_LOCKED, '帳號已停用', 403);
        }

        if (! $passwordMatches) {
            $user->increment('failed_login_attempts');
            if ($user->failed_login_attempts >= self::MAX_FAILED_ATTEMPTS) {
                $user->forceFill([
                    'locked_until' => now()->addMinutes(self::LOCK_MINUTES),
                    'failed_login_attempts' => 0,
                ])->save();
                throw new DomainException(ErrorCodes::ACCOUNT_LOCKED, '登入失敗次數過多，帳號已鎖定', 403);
            }
            throw new DomainException(ErrorCodes::INVALID_CREDENTIALS, '帳號或密碼錯誤', 401);
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        $token = $user->createToken('auth')->plainTextToken;

        EventBus::emit('user.logged_in', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return ['user' => $user, 'token' => $token];
    }
}
