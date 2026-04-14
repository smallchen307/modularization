<?php

namespace Modules\Auth\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Modules\Auth\Actions\LoginUser;
use Modules\Auth\Actions\RegisterUser;
use Modules\Auth\Actions\UpdatePassword;
use Modules\Auth\Actions\UpdateProfile;
use Modules\Auth\Http\Requests\ForgotPasswordRequest;
use Modules\Auth\Http\Requests\LoginRequest;
use Modules\Auth\Http\Requests\RegisterRequest;
use Modules\Auth\Http\Requests\ResetPasswordRequest;
use Modules\Auth\Http\Requests\UpdatePasswordRequest;
use Modules\Auth\Http\Requests\UpdateProfileRequest;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUser $action): JsonResponse
    {
        $user = $action->handle($request->validated());

        return ApiResponse::ok([
            'user' => $this->userPayload($user),
            'token' => $user->createToken('auth')->plainTextToken,
        ]);
    }

    public function login(LoginRequest $request, LoginUser $action): JsonResponse
    {
        $result = $action->handle($request->string('email'), $request->string('password'));

        return ApiResponse::ok([
            'user' => $this->userPayload($result['user']),
            'token' => $result['token'],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return ApiResponse::ok(['status' => 'logged_out']);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::ok([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        // Always return success to avoid account enumeration; log status.
        return ApiResponse::ok([
            'status' => $status === Password::RESET_LINK_SENT ? 'sent' : 'not_found_or_throttled',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
                $user->tokens()->delete();
                event(new PasswordReset($user));
                \App\Core\EventBus::emit('user.password_reset', ['user_id' => $user->id]);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new DomainException(ErrorCodes::RESET_TOKEN_INVALID, '重設連結無效或已過期', 422);
        }

        return ApiResponse::ok(['status' => 'reset']);
    }

    public function updateProfile(UpdateProfileRequest $request, UpdateProfile $action): JsonResponse
    {
        $user = $action->handle($request->user(), $request->validated());

        return ApiResponse::ok(['user' => $this->userPayload($user)]);
    }

    public function updatePassword(UpdatePasswordRequest $request, UpdatePassword $action): JsonResponse
    {
        $action->handle(
            $request->user(),
            $request->string('current_password'),
            $request->string('password'),
        );

        return ApiResponse::ok(['status' => 'password_updated']);
    }

    private function userPayload(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return $user->only([
            'id', 'name', 'email', 'phone_raw', 'is_active', 'email_verified_at',
        ]);
    }
}
