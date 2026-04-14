<?php

namespace Modules\Content\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Actions\DeletePost;
use Modules\Content\Actions\UpsertPost;
use Modules\Content\Http\Requests\PostRequest;
use Modules\Content\Models\Post;

class PostController extends Controller
{
    // ------------------------------------------------------------------
    // Public endpoints (no auth required)
    // ------------------------------------------------------------------

    /**
     * Public listing: only published posts where published_at <= now().
     * Supports filter[category_id], q (title+excerpt), sort=-published_at default.
     */
    public function publicList(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = Post::query()
            ->where('status', Post::STATUS_PUBLISHED)
            ->where('published_at', '<=', now());

        $qf->apply($query, [
            'searchable'  => ['title', 'excerpt'],
            'sortable'    => ['published_at', 'sort', 'id', 'title', 'is_featured'],
            'filterable'  => ['category_id', 'locale', 'is_featured'],
            'defaultSort' => [['field' => 'published_at', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    /**
     * Public single post by slug — must be published and published_at <= now().
     */
    public function publicShow(string $slug): JsonResponse
    {
        $post = Post::where('slug', $slug)
            ->where('status', Post::STATUS_PUBLISHED)
            ->where('published_at', '<=', now())
            ->first();

        if ($post === null) {
            throw new DomainException(ErrorCodes::RESOURCE_NOT_FOUND, 'Post not found', 404);
        }

        return ApiResponse::ok(['item' => $post]);
    }

    // ------------------------------------------------------------------
    // Admin endpoints (auth:sanctum + can:posts:manage)
    // ------------------------------------------------------------------

    public function adminList(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = Post::query()->withTrashed(false);

        $qf->apply($query, [
            'searchable'  => ['title', 'excerpt'],
            'sortable'    => ['id', 'title', 'status', 'published_at', 'sort', 'created_at'],
            'filterable'  => ['status', 'category_id', 'author_id', 'locale', 'is_featured'],
            'defaultSort' => [['field' => 'created_at', 'dir' => 'desc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    public function adminShow(int $id): JsonResponse
    {
        $post = Post::findOrFail($id);

        return ApiResponse::ok(['item' => $post]);
    }

    public function store(PostRequest $request): JsonResponse
    {
        $post = (new UpsertPost)->handle(null, $request->validated(), $request->user()?->id);

        return ApiResponse::ok(['item' => $post]);
    }

    public function update(PostRequest $request, int $id): JsonResponse
    {
        $post = (new UpsertPost)->handle($id, $request->validated());

        return ApiResponse::ok(['item' => $post]);
    }

    public function destroy(int $id): JsonResponse
    {
        (new DeletePost)->handle($id);

        return ApiResponse::ok(['deleted' => true]);
    }
}
