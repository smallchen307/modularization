<?php
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(["web", "auth:sanctum"])->group(function () {
    Route::get("/admin/panel/files", fn () => Inertia::render("Admin/Files"))
        ->name("admin.panel.files");
});
