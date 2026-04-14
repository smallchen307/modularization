<?php

namespace Modules\Faq\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\QueryFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Faq\Actions\DeleteFaq;
use Modules\Faq\Actions\UpsertFaq;
use Modules\Faq\Http\Requests\FaqRequest;
use Modules\Faq\Models\Faq;
use Modules\Faq\Models\FaqCategory;

class FaqController extends Controller
{
    // ------------------------------------------------------------------
    // Public endpoints (no auth required)
    // ------------------------------------------------------------------

    /**
     * Public listing: only active FAQs with active categories.
     * Sorted by category.sort asc, faq.sort asc, id asc.
     * Supports ?category_id=N and ?locale=zh-TW filters.
     */
    public function publicList(Request $request): JsonResponse
    {
        $query = Faq::query()
            ->where('faqs.is_active', true)
            ->leftJoin('faq_categories', 'faqs.category_id', '=', 'faq_categories.id')
            ->where(function ($q) {
                $q->whereNull('faqs.category_id')
                  ->orWhere('faq_categories.is_active', true);
            })
            ->select('faqs.*');

        if ($request->filled('category_id')) {
            $query->where('faqs.category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('locale')) {
            $query->where('faqs.locale', $request->input('locale'));
        }

        $query->orderBy('faq_categories.sort', 'asc')
              ->orderBy('faqs.sort', 'asc')
              ->orderBy('faqs.id', 'asc');

        $perPage = (int) ($request->input('per_page', 50));
        $page    = (int) ($request->input('page', 1));

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        // Sanitize answers in the output collection
        $items = collect($paginator->items())->map(function (Faq $faq) {
            $faq->answer = $this->sanitizeAnswer($faq->answer);
            return $faq;
        })->all();

        return response()->json([
            'items'    => $items,
            'page'     => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total'    => $paginator->total(),
        ]);
    }

    // ------------------------------------------------------------------
    // Admin endpoints (auth:sanctum + can:faqs:manage)
    // ------------------------------------------------------------------

    public function adminList(Request $request): JsonResponse
    {
        $qf = QueryFilter::fromRequest($request);

        $query = Faq::query();

        $qf->apply($query, [
            'searchable'  => ['question'],
            'sortable'    => ['id', 'sort', 'is_active', 'category_id', 'locale', 'created_at'],
            'filterable'  => ['is_active', 'category_id', 'locale'],
            'defaultSort' => [['field' => 'sort', 'dir' => 'asc'], ['field' => 'id', 'dir' => 'asc']],
        ]);

        $paginator = $query->paginate($qf->perPage, ['*'], 'page', $qf->page);

        return ApiResponse::list($paginator);
    }

    public function adminShow(int $id): JsonResponse
    {
        $faq = Faq::findOrFail($id);

        return ApiResponse::ok(['item' => $faq]);
    }

    public function store(FaqRequest $request): JsonResponse
    {
        $faq = (new UpsertFaq)->handle(null, $request->validated());

        return ApiResponse::ok(['item' => $faq]);
    }

    public function update(FaqRequest $request, int $id): JsonResponse
    {
        $faq = (new UpsertFaq)->handle($id, $request->validated());

        return ApiResponse::ok(['item' => $faq]);
    }

    public function destroy(int $id): JsonResponse
    {
        (new DeleteFaq)->handle($id);

        return ApiResponse::ok(['deleted' => true]);
    }

    /**
     * Strip XSS vectors from answer HTML before serving to public consumers.
     */
    private function sanitizeAnswer(?string $answer): ?string
    {
        if ($answer === null || $answer === '') {
            return $answer;
        }

        $answer = preg_replace(
            '#<\s*(script|iframe|object|embed|style|link|meta|svg)[^>]*>.*?<\s*/\s*\\1\s*>#is',
            '',
            $answer
        );

        $answer = preg_replace(
            '#<\s*(script|iframe|object|embed|style|link|meta|svg)[^>]*/?>#i',
            '',
            $answer
        );

        $answer = preg_replace('#\s+on[a-z]+\s*=\s*("([^"]*)"|\'([^\']*)\'|[^\s>]+)#i', '', $answer);

        $answer = preg_replace('#(href|src)\s*=\s*("|\')\s*(javascript|vbscript|data):[^"\']*\\2#i', '$1=$2#$2', $answer);

        return $answer;
    }
}
