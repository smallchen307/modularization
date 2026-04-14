<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Minimal Inertia stubs — full React pages to be built later.
// Placeholder routes exist so links don't 404 and smoke tests can hit them.
Route::get('/login', fn () => Inertia::render('Welcome', ['message' => '會員登入（待實作頁面）']));
Route::get('/register', fn () => Inertia::render('Welcome', ['message' => '會員註冊（待實作頁面）']));
Route::get('/forgot-password', fn () => Inertia::render('Welcome', ['message' => '忘記密碼（待實作頁面）']));
Route::get('/reset-password', fn () => Inertia::render('Welcome', ['message' => '重設密碼（待實作頁面）']));
Route::get('/member', fn () => Inertia::render('Welcome', ['message' => '會員中心（待實作頁面）']));
Route::get('/member/profile', fn () => Inertia::render('Welcome', ['message' => '個人資料（待實作頁面）']));
Route::get('/member/password', fn () => Inertia::render('Welcome', ['message' => '修改密碼（待實作頁面）']));
Route::get('/admin/login', fn () => Inertia::render('Welcome', ['message' => '後台登入（待實作頁面）']));
Route::get('/admin/settings/oauth', fn () => Inertia::render('Welcome', ['message' => 'OAuth 設定（待實作頁面）']));
