<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(["web", "auth:sanctum"])->group(function () {
    Route::get("/admin/panel/notifications", fn () => Inertia::render("Admin/Notifications"))
        ->name("admin.panel.notifications");
});
