<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

// Real Inertia pages live under modules/module-auth/resources/js/Pages/Auth/.
// Page name "Auth/Login" resolves via the host's app.jsx module-aware resolver.
Route::get('/login', fn () => Inertia::render('Auth/Login'))->name('login');
Route::get('/admin/login', fn () => Inertia::render('Auth/Login'))->name('admin.login');

/**
 * Session-based login. This is the endpoint admin forms hit — it creates a
 * real web session (`auth()->check()` returns true everywhere after this),
 * which is what /admin/* routes actually verify.
 *
 * The API-token login at /api/auth/login still exists for non-browser clients.
 */
Route::post('/login', function (Request $request) {
    $data = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    $key = 'login:'.strtolower($data['email']).'|'.$request->ip();
    if (RateLimiter::tooManyAttempts($key, 10)) {
        throw ValidationException::withMessages([
            'email' => '嘗試次數過多，請稍後再試。',
        ]);
    }

    if (! Auth::attempt($data, remember: true)) {
        RateLimiter::hit($key, 60 * 5);
        throw ValidationException::withMessages([
            'email' => '帳號或密碼錯誤。',
        ]);
    }

    RateLimiter::clear($key);
    $request->session()->regenerate();

    return response()->json([
        'ok'   => true,
        'user' => [
            'id'    => Auth::id(),
            'email' => Auth::user()->email,
            'name'  => Auth::user()->name,
        ],
    ]);
})->middleware('web')->name('login.submit');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return response()->json(['ok' => true]);
})->middleware('web')->name('logout');

/**
 * Dev-only diagnostic — answers the question "is my web session actually
 * logging me in?" without having to tail every middleware layer.
 */
Route::get('/_auth/whoami', function (Request $request) {
    abort_unless(app()->environment(['local', 'testing', 'development']), 404);

    return response()->json([
        'session_id'      => $request->hasSession() ? $request->session()->getId() : null,
        'auth_check'      => Auth::check(),
        'auth_id'         => Auth::id(),
        'auth_user_email' => Auth::user()?->email,
        'guards'          => [
            'web_check'     => Auth::guard('web')->check(),
            'sanctum_check' => Auth::guard('sanctum')->check(),
        ],
    ]);
})->middleware('web');

// Real pages for auth module
Route::get('/register', fn () => Inertia::render('Auth/Register'))->name('register');
Route::get('/forgot-password', fn () => Inertia::render('Welcome', ['message' => '忘記密碼（待實作頁面）']));
Route::get('/reset-password', fn () => Inertia::render('Welcome', ['message' => '重設密碼（待實作頁面）']));

// Member area — requires auth session
Route::middleware(['web', 'auth:sanctum'])->group(function () {
    Route::get('/member', fn () => Inertia::render('Member/Index'))->name('member.index');
    Route::get('/member/profile', fn () => Inertia::render('Member/Profile'))->name('member.profile');
    Route::get('/member/password', fn () => Inertia::render('Member/Password'))->name('member.password');
});

Route::get('/admin/settings/oauth', fn () => Inertia::render('Welcome', ['message' => 'OAuth 設定（待實作頁面）']));

// Admin users & roles management
Route::middleware(['web', 'auth:sanctum'])->group(function () {
    Route::get('/admin/panel/users', fn () => \Inertia\Inertia::render('Admin/Users'))
        ->name('admin.panel.users');
});
