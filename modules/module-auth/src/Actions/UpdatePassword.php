<?php

namespace Modules\Auth\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UpdatePassword
{
    public function handle(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw new DomainException(ErrorCodes::INVALID_CREDENTIALS, '現在密碼錯誤', 401);
        }

        $user->forceFill([
            'password' => Hash::make($newPassword),
        ])->save();

        $user->tokens()->delete();

        EventBus::emit('user.password_reset', [
            'user_id' => $user->id,
        ]);
    }
}
