<?php

namespace Modules\Auth\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Auth\Models\SocialAccount;

/**
 * FR-AUTH-013/014: delete personal data by anonymization (Ch.27.5).
 * Chose anonymize over hard delete to preserve FK integrity across modules.
 */
class AnonymizeUser
{
    public function handle(User $user, string $passwordConfirmation): void
    {
        if (! Hash::check($passwordConfirmation, $user->password)) {
            throw new DomainException(ErrorCodes::INVALID_CREDENTIALS, '密碼驗證失敗', 401);
        }

        DB::transaction(function () use ($user) {
            SocialAccount::where('user_id', $user->id)->delete();

            $user->forceFill([
                'name' => '[anonymized]',
                'email' => 'anonymized+'.Str::uuid().'@anonymized.local',
                'password' => Hash::make(Str::random(40)),
                'phone_raw' => null,
                'phone_e164' => null,
                'avatar_file_id' => null,
                'is_active' => false,
                'anonymized_at' => now(),
            ])->save();

            $user->tokens()->delete();
        });

        EventBus::emit('user.anonymized', [
            'user_id' => $user->id,
        ]);
    }
}
