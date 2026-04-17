<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Modules\Booking\Models\Service;

/**
 * Public booking storefront — services listing. The interactive booking
 * flow (time-slot picker + POST /api/bookings) will be added in a follow-up
 * Sprint together with the AvailabilityController front-end wiring.
 */
Route::middleware(['web'])->group(function () {

    Route::get('/services', function () {
        $services = Service::where('is_active', true)
            ->orderBy('sort')->orderBy('id')
            ->get(['id', 'name', 'slug', 'description', 'duration_minutes', 'price']);

        return Inertia::render('Services/Index', [
            'services' => $services,
        ]);
    })->name('services.index');

    Route::get('/services/{slug}', function (string $slug) {
        $service = Service::where('slug', $slug)->where('is_active', true)->first();
        abort_if($service === null, 404);

        return Inertia::render('Services/Show', [
            'service' => $service,
        ]);
    })->where('slug', '[a-z0-9][a-z0-9-]*')->name('services.show');
});

Route::middleware(['web', 'auth:sanctum'])->group(function () {
    Route::get('/admin/panel/bookings', fn () => Inertia::render('Admin/Bookings'))
        ->name('admin.panel.bookings');

    Route::get('/admin/panel/services', fn () => Inertia::render('Admin/Services'))
        ->name('admin.panel.services');

    Route::get('/admin/panel/services/api', function () {
        abort_unless(auth()->user()?->can('services:manage'), 403);

        return response()->json([
            'items' => \Modules\Booking\Models\Service::orderBy('sort')->orderBy('id')->get(),
        ]);
    })->name('admin.panel.services.api');

    Route::get('/admin/panel/providers', fn () => Inertia::render('Admin/Providers'))
        ->name('admin.panel.providers');

    Route::get('/admin/panel/providers/api', function () {
        return response()->json([
            'items' => \Modules\Booking\Models\Provider::withCount('schedules')
                ->orderBy('id')->get(),
        ]);
    })->name('admin.panel.providers.api');
});

// Public booking page
Route::middleware(['web'])->group(function () {
    Route::get('/booking', function () {
        $services = \Modules\Booking\Models\Service::where('is_active', true)
            ->orderBy('sort')->orderBy('id')
            ->get(['id', 'name', 'duration_minutes', 'price']);

        return Inertia::render('Booking', ['services' => $services]);
    })->name('booking');
});
