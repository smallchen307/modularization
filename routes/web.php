<?php

use App\Core\ArchitectureInspector;
use App\Core\ModuleInspector;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (ModuleInspector $inspector, ArchitectureInspector $arch) {
    $data = $inspector->all();
    $overview = $arch->overview();

    return Inertia::render('Home', [
        'modules'             => $data['modules'],
        'entries'             => $inspector->entries(),
        'preset'              => $data['preset'],
        'website_type'        => $overview['website_type'] ?? null,
        'description'         => $overview['description'] ?? null,
        'managed_objects'     => $overview['managed_objects'] ?? [],
        'public_entries'      => $overview['public_entries']  ?? [],
        'dev_tools_available' => app()->environment(['local', 'testing', 'development']),
    ]);
})->name('home');

// Developer-only inspection dashboard. Gated to local / testing to avoid
// leaking internal structure in production.
Route::get('/_modules', function (ModuleInspector $inspector) {
    abort_unless(app()->environment(['local', 'testing', 'development']), 404);

    return Inertia::render('Modules/Dashboard', $inspector->all());
})->name('modules.dashboard');

// Architecture overview — what this project IS (preset, website type, managed
// objects, entries, seeders, acceptance) vs /_modules (what's actually running).
Route::get('/_architecture', function (ArchitectureInspector $inspector) {
    abort_unless(app()->environment(['local', 'testing', 'development']), 404);

    return Inertia::render('Modules/Architecture', $inspector->overview());
})->name('modules.architecture');

// ── Builder Web 控制台（Phase 2）────────────────────────
// 主互動入口 — 選網站類型 → preset → 模組 → 預覽 → build
Route::middleware(['web'])->group(function () {
    Route::get('/__builder', [\App\Http\Controllers\BuilderController::class, 'index'])
        ->name('builder.index');

    Route::post('/__builder/resolve', [\App\Http\Controllers\BuilderController::class, 'resolve'])
        ->name('builder.resolve');

    Route::post('/__builder/build', [\App\Http\Controllers\BuilderController::class, 'build'])
        ->name('builder.build');
});

