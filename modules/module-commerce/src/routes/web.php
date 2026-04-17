<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Modules\Commerce\Models\Product;

/**
 * Public commerce storefront — product listing + detail as Inertia pages.
 * /api/cart supports both guest (session_id) and member (user_id) carts,
 * so Products/Show.jsx can POST directly without forcing login. Full
 * cart + checkout UI comes in a later Sprint C chunk.
 */
Route::middleware(['web'])->group(function () {

    Route::get('/products', function (Request $request) {
        $perPage = min(48, max(1, (int) $request->query('per_page', 12)));
        $page    = max(1, (int) $request->query('page', 1));

        $paginator = Product::query()
            ->where('is_active', true)
            ->with(['variants' => function ($q) {
                $q->where('is_active', true)->orderBy('sort')->orderBy('id');
            }])
            ->orderBy('sort')->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);

        return Inertia::render('Products/Index', [
            'items'     => $paginator->items(),
            'total'     => $paginator->total(),
            'page'      => $paginator->currentPage(),
            'per_page'  => $paginator->perPage(),
            'last_page' => $paginator->lastPage(),
        ]);
    })->name('products.index');

    Route::get('/products/{slug}', function (string $slug) {
        $product = Product::with(['variants' => function ($q) {
            $q->where('is_active', true)->orderBy('sort')->orderBy('id');
        }])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        abort_if($product === null, 404);

        return Inertia::render('Products/Show', [
            'product' => $product,
        ]);
    })->where('slug', '[a-z0-9][a-z0-9-]*')->name('products.show');
});

Route::middleware(['web', 'auth:sanctum'])->group(function () {
    Route::get('/admin/panel/orders', fn () => Inertia::render('Admin/Orders'))
        ->name('admin.panel.orders');

    Route::get('/admin/panel/products', fn () => Inertia::render('Admin/Products'))
        ->name('admin.panel.products');

    Route::get('/admin/panel/products/api', function () {
        abort_unless(auth()->user()?->can('products:view'), 403);

        return response()->json([
            'items' => Product::withCount('variants')
                ->orderBy('sort')->orderBy('id')
                ->get(),
        ]);
    })->name('admin.panel.products.api');
});

// Public storefront pages — cart + checkout
Route::middleware(['web'])->group(function () {
    Route::get('/cart', fn () => Inertia::render('Cart'))->name('cart');
    Route::get('/checkout', fn () => Inertia::render('Checkout'))->name('checkout');
});
