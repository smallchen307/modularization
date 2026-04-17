<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Admin role management UI stubs — require auth like all admin routes.
Route::middleware(['web', 'auth:sanctum', 'can:roles:view'])->group(function () {
    Route::get('/admin/roles', fn () => Inertia::render('Welcome', ['message' => '角色列表（待實作頁面）']));
    Route::get('/admin/roles/{id}', fn ($id) => Inertia::render('Welcome', ['message' => "角色編輯 #{$id}（待實作頁面）"]));
});
