<?php

namespace Modules\Content\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Http\Requests\CategoryRequest;
use Modules\Content\Models\Category;

class CategoryController extends Controller
{
    // ------------------------------------------------------------------
    // Public endpoint (no auth required)
    // ------------------------------------------------------------------

    /**
     * Return only active categories.
     */
    public function publicList(): JsonResponse
    {
        $categories = Category::where('is_active', true)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return ApiResponse::list($categories->all());
    }

    // ------------------------------------------------------------------
    // Admin endpoints (auth:sanctum + can:categories:manage)
    // ------------------------------------------------------------------

    public function adminList(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = Category::query();

        $qf->apply($query, [
            'searchable'  => ['name', 'slug'],
            'sortable'    => ['id', 'name', 'sort', 'is_active'],
            'filterable'  => ['is_active', 'parent_id'],
            'defaultSort' => [['field' => 'sort', 'dir' => 'asc'], ['field' => 'id', 'dir' => 'asc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    public function adminShow(int $id): JsonResponse
    {
        $category = Category::findOrFail($id);

        return ApiResponse::ok(['item' => $category]);
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return ApiResponse::ok(['item' => $category]);
    }

    public function update(CategoryRequest $request, int $id): JsonResponse
    {
        $category = Category::findOrFail($id);
        $category->update($request->validated());

        return ApiResponse::ok(['item' => $category]);
    }

    public function destroy(int $id): JsonResponse
    {
        Category::findOrFail($id)->delete();

        return ApiResponse::ok(['deleted' => true]);
    }
}
