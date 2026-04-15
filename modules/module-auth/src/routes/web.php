<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Real Inertia pages live under modules/module-auth/resources/js/Pages/Auth/.
// Page name "Auth/Login" resolves via the host's app.jsx module-aware resolver.
Route::get('/login', fn () => Inertia::render('Auth/Login'))->name('login');
Route::get('/register', fn () => Inertia::render('Welcome', ['message' => '會員註冊（待實作頁面）']));
Route::get('/forgot-password', fn () => Inertia::render('Welcome', ['message' => '忘記密碼（待實作頁面）']));
Route::get('/reset-password', fn () => Inertia::render('Welcome', ['message' => '重設密碼（待實作頁面）']));
Route::get('/member', fn () => Inertia::render('Welcome', ['message' => '會員中心（待實作頁面）']));
Route::get('/member/profile', fn () => Inertia::render('Welcome', ['message' => '個人資料（待實作頁面）']));
Route::get('/member/password', fn () => Inertia::render('Welcome', ['message' => '修改密碼（待實作頁面）']));
Route::get('/admin/login', fn () => Inertia::render('Welcome', ['message' => '後台登入（待實作頁面）']));
Route::get('/admin/settings/oauth', fn () => Inertia::render('Welcome', ['message' => 'OAuth 設定（待實作頁面）']));
