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
     * @return array{user: User, token: string}
     */
    public function handle(string $email, string $password): array
    {
        /** @var User|null $user */
        $user = User::query()
            ->whereNull('anonymized_at')
            ->where('email', strtolower($email))
            ->first();

        if (! $user) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, '帳號或密碼錯誤', 401);
        }

        if ($user->locked_until && Carbon::parse($user->locked_until)->isFuture()) {
            throw new DomainException(ErrorCodes::ACCOUNT_LOCKED, '帳號已被鎖定，請稍後再試', 423);
        }

        if (! $user->is_active) {
            throw new DomainException(ErrorCodes::ACCOUNT_LOCKED, '帳號已停用', 423);
        }

        if (! Hash::check($password, $user->password)) {
            $user->increment('failed_login_attempts');
            if ($user->failed_login_attempts >= self::MAX_FAILED_ATTEMPTS) {
                $user->forceFill([
                    'locked_until' => now()->addMinutes(self::LOCK_MINUTES),
                    'failed_login_attempts' => 0,
                ])->save();
                throw new DomainException(ErrorCodes::ACCOUNT_LOCKED, '登入失敗次數過多，帳號已鎖定', 423);
            }
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, '帳號或密碼錯誤', 401);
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
