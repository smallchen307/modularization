<?php

namespace Modules\Faq\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Faq\Actions\DeleteFaqCategory;
use Modules\Faq\Actions\UpsertFaqCategory;
use Modules\Faq\Http\Requests\FaqCategoryRequest;
use Modules\Faq\Models\FaqCategory;

class FaqCategoryController extends Controller
{
    // ------------------------------------------------------------------
    // Public endpoint (no auth required)
    // ------------------------------------------------------------------

    /**
     * Return only active FAQ categories, ordered by sort then id.
     */
    public function publicList(): JsonResponse
    {
        $categories = FaqCategory::where('is_active', true)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return ApiResponse::list($categories->all());
    }

    // ------------------------------------------------------------------
    // Admin endpoints (auth:sanctum + can:faq_categories:manage)
    // ------------------------------------------------------------------

    public function adminList(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = FaqCategory::query();

        $qf->apply($query, [
            'searchable'  => ['name', 'slug'],
            'sortable'    => ['id', 'name', 'sort', 'is_active'],
            'filterable'  => ['is_active'],
            'defaultSort' => [['field' => 'sort', 'dir' => 'asc'], ['field' => 'id', 'dir' => 'asc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    public function adminShow(int $id): JsonResponse
    {
        $category = FaqCategory::findOrFail($id);

        return ApiResponse::ok(['item' => $category]);
    }

    public function store(FaqCategoryRequest $request): JsonResponse
    {
        $category = (new UpsertFaqCategory)->handle(null, $request->validated());

        return ApiResponse::ok(['item' => $category]);
    }

    public function update(FaqCategoryRequest $request, int $id): JsonResponse
    {
        $category = (new UpsertFaqCategory)->handle($id, $request->validated());

        return ApiResponse::ok(['item' => $category]);
    }

    public function destroy(int $id): JsonResponse
    {
        (new DeleteFaqCategory)->handle($id);

        return ApiResponse::ok(['deleted' => true]);
    }
}
