<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['web'])->group(function () {
    Route::get('/admin/panel/settings', function () {
        abort_unless(auth()->check(), 401);
        // Controller 側帶初始 shell data；真實 list 由前端打 GET /admin/settings
        return Inertia::render('Admin/Settings');
    })->middleware('auth:sanctum')->name('admin.panel.settings');
});
