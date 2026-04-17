<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(["web", "auth:sanctum"])->group(function () {
    Route::get("/admin/panel/seo", fn () => Inertia::render("Admin/Seo"))
        ->name("admin.panel.seo");
});
