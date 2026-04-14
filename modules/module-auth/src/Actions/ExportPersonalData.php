<?php

namespace Modules\Auth\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Modules\Auth\Models\SocialAccount;

/**
 * FR-AUTH-013/014: export personal data after password re-verification.
 */
class ExportPersonalData
{
    /**
     * @return array<string, mixed>
     */
    public function handle(User $user, string $passwordConfirmation): array
    {
        if (! Hash::check($passwordConfirmation, $user->password)) {
            throw new DomainException(ErrorCodes::INVALID_CREDENTIALS, '密碼驗證失敗', 401);
        }

        $socialAccounts = SocialAccount::where('user_id', $user->id)
            ->get(['provider', 'provider_user_id', 'provider_email', 'created_at'])
            ->toArray();

        $data = [
            'user' => $user->only([
                'id', 'name', 'email', 'phone_raw', 'phone_e164',
                'email_verified_at', 'last_login_at', 'created_at', 'updated_at',
            ]),
            'social_accounts' => $socialAccounts,
            'exported_at' => now()->toIso8601String(),
        ];

        EventBus::emit('user.personal_data_exported', [
            'user_id' => $user->id,
        ]);

        return $data;
    }
}
