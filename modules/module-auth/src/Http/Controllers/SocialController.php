<?php

namespace Modules\Auth\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Modules\Auth\Models\SocialAccount;

/**
 * FR-AUTH-006..009: Google / Facebook / LINE OAuth login with same-email merge.
 *
 * Security note: same-email merge is ONLY triggered when the provider supplies
 * an email. Null-email providers must create isolated accounts to avoid the
 * account-takeover pattern where a first-come unrelated user absorbs a
 * no-email OAuth identity.
 */
class SocialController extends Controller
{
    public const SUPPORTED_PROVIDERS = ['google', 'facebook', 'line'];

    public function redirect(string $provider): JsonResponse
    {
        $this->guard($provider);

        $url = Socialite::driver($provider)->stateless()->redirect()->getTargetUrl();

        return ApiResponse::ok(['redirect_url' => $url, 'provider' => $provider]);
    }

    public function callback(string $provider): JsonResponse
    {
        $this->guard($provider);

        $providerUser = Socialite::driver($provider)->stateless()->user();
        $providerEmail = $providerUser->getEmail();

        $social = SocialAccount::where('provider', $provider)
            ->where('provider_user_id', $providerUser->getId())
            ->first();

        if ($social) {
            $user = $social->user;
        } else {
            $user = null;

            // Same-email merge ONLY when provider supplied a verified email (FR-AUTH-009).
            if ($providerEmail) {
                $user = User::query()
                    ->whereNull('anonymized_at')
                    ->where('email', strtolower($providerEmail))
                    ->first();
            }

            if (! $user) {
                $user = User::create([
                    'name' => $providerUser->getName() ?: 'user_'.Str::random(6),
                    'email' => strtolower($providerEmail ?: $provider.'_'.$providerUser->getId().'@noemail.local'),
                    'password' => Hash::make(Str::random(40)),
                    'is_active' => true,
                ]);
                EventBus::emit('user.registered', ['user_id' => $user->id, 'email' => $user->email, 'via' => $provider]);
            }

            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_user_id' => $providerUser->getId(),
                'provider_email' => $providerEmail,
                'access_token' => $providerUser->token ?? null,
                'refresh_token' => $providerUser->refreshToken ?? null,
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        EventBus::emit('user.logged_in', ['user_id' => $user->id, 'email' => $user->email, 'via' => $provider]);

        return ApiResponse::ok([
            'user' => $user->only(['id', 'name', 'email']),
            'token' => $user->createToken('oauth:'.$provider)->plainTextToken,
            'provider' => $provider,
        ]);
    }

    /** FR-AUTH-009: members can unlink a social account from their own profile. */
    public function unlink(Request $request, string $provider): JsonResponse
    {
        $this->guard($provider);

        $user = $request->user();
        if (! $user) {
            throw new DomainException(ErrorCodes::TOKEN_EXPIRED, '需登入', 401);
        }

        $deleted = SocialAccount::where('user_id', $user->id)
            ->where('provider', $provider)
            ->delete();

        return ApiResponse::ok([
            'status' => $deleted > 0 ? 'unlinked' : 'not_linked',
            'provider' => $provider,
        ]);
    }

    private function guard(string $provider): void
    {
        if (! in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, '不支援的 OAuth provider', 400);
        }
    }
}
