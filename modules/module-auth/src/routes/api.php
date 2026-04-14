<?php

use Illuminate\Support\Facades\Route;
use Modules\Auth\Http\Controllers\AuthController;
use Modules\Auth\Http\Controllers\PersonalDataController;
use Modules\Auth\Http\Controllers\SocialController;

Route::prefix('api/auth')->group(function () {
    // Public endpoints (rate-limited to mitigate brute force — FR-AUTH-012)
    Route::middleware('throttle:auth')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('register', [AuthController::class, 'register']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    // OAuth (stateless via Socialite)
    Route::get('redirect/{provider}', [SocialController::class, 'redirect']);
    Route::get('callback/{provider}', [SocialController::class, 'callback']);

    // Authenticated
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::put('password', [AuthController::class, 'updatePassword']);
        Route::delete('social/{provider}', [SocialController::class, 'unlink']);
    });
});

// Personal data (FR-AUTH-013/014) requires auth + password re-verification
Route::middleware('auth:sanctum')->group(function () {
    Route::get('api/users/{id}/export-personal-data', [PersonalDataController::class, 'export']);
    Route::delete('api/users/{id}/personal-data', [PersonalDataController::class, 'destroy']);
});
