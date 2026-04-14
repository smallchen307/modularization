<?php

namespace Modules\Auth\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Modules\Auth\Models\SocialAccount;

/**
 * FR-AUTH-006..009: Google / Facebook / LINE OAuth login with same-email merge.
 * LINE requires socialite-providers/line which user installs ad-hoc; this
 * controller accepts the provider by name and delegates to Socialite.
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

        $social = SocialAccount::where('provider', $provider)
            ->where('provider_user_id', $providerUser->getId())
            ->first();

        if ($social) {
            $user = $social->user;
        } else {
            $user = User::query()
                ->whereNull('anonymized_at')
                ->when($providerUser->getEmail(), fn ($q, $email) => $q->where('email', strtolower($email)))
                ->first();

            if (! $user) {
                $user = User::create([
                    'name' => $providerUser->getName() ?: 'user_'.Str::random(6),
                    'email' => strtolower($providerUser->getEmail() ?: $provider.'_'.$providerUser->getId().'@noemail.local'),
                    'password' => Hash::make(Str::random(40)),
                    'is_active' => true,
                ]);
                EventBus::emit('user.registered', ['user_id' => $user->id, 'email' => $user->email]);
            }

            SocialAccount::create([
                'user_id' => $user->id,
                'provider' => $provider,
                'provider_user_id' => $providerUser->getId(),
                'provider_email' => $providerUser->getEmail(),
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

    private function guard(string $provider): void
    {
        if (! in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, '不支援的 OAuth provider', 400);
        }
    }
}
