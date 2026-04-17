<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Modules\Content\Models\Category;
use Modules\Content\Models\Post;

/**
 * Public content pages — Inertia renders that share server-queried data
 * directly with the React page. Admin routes stay in api.php (JSON).
 */
Route::middleware(['web'])->group(function () {

    Route::get('/posts', function (Request $request) {
        $perPage = min(50, max(1, (int) $request->query('per_page', 12)));
        $page    = max(1, (int) $request->query('page', 1));
        $categoryId = $request->query('category_id');

        $query = Post::query()
            ->where('status', 'published')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return Inertia::render('Posts/Index', [
            'items'      => $paginator->items(),
            'total'      => $paginator->total(),
            'page'       => $paginator->currentPage(),
            'per_page'   => $paginator->perPage(),
            'last_page'  => $paginator->lastPage(),
            'categories' => Category::where('is_active', true)
                ->orderBy('sort')->orderBy('id')
                ->get(['id', 'name', 'slug']),
            'active_category_id' => $categoryId ? (int) $categoryId : null,
        ]);
    })->name('posts.index');

    Route::get('/posts/{slug}', function (string $slug) {
        $post = Post::with('category:id,name,slug')
            ->where('slug', $slug)
            ->where('status', 'published')
            ->where('published_at', '<=', now())
            ->first();

        abort_if($post === null, 404);

        $related = Post::where('status', 'published')
            ->where('published_at', '<=', now())
            ->where('id', '!=', $post->id)
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->orderByDesc('published_at')
            ->limit(3)
            ->get(['id', 'title', 'slug', 'excerpt', 'published_at']);

        return Inertia::render('Posts/Show', [
            'post'    => $post,
            'related' => $related,
        ]);
    })->where('slug', '[a-z0-9][a-z0-9-]*')->name('posts.show');
});

// Admin CRUD for posts
Route::middleware(['web', 'auth:sanctum'])->group(function () {
    Route::get('/admin/panel/posts', fn () => Inertia::render('Admin/Posts'))
        ->name('admin.panel.posts');
});
