<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['web', 'auth:sanctum'])->group(function () {
    Route::get('/admin/panel', function () {
        return Inertia::render('Admin/Dashboard');
    })->name('admin.panel');
});
