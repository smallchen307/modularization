<?php

namespace Modules\Seo\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Seo\Actions\UpsertSeoMeta;
use Modules\Seo\Http\Requests\UpsertSeoRequest;
use Modules\Seo\Models\SeoMeta;

class SeoController extends Controller
{
    /**
     * GET /api/seo/{routeKey}
     * Public endpoint — no auth required. Accepts optional ?locale= query param.
     */
    public function show(Request $request, string $routeKey): JsonResponse
    {
        $locale = $request->query('locale') ?: null;

        $record = SeoMeta::byRouteKey($routeKey, $locale)->first();

        if ($record === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "SEO meta for '{$routeKey}' not found.",
                404
            );
        }

        return ApiResponse::ok($this->format($record));
    }

    /**
     * PUT /api/seo/{routeKey}
     * Requires auth:sanctum + can:seo:update.
     */
    public function update(UpsertSeoRequest $request, string $routeKey): JsonResponse
    {
        $action = new UpsertSeoMeta;
        $record = $action->handle($routeKey, $request->validated());

        return ApiResponse::ok($this->format($record));
    }

    private function format(SeoMeta $record): array
    {
        return [
            'id'               => $record->id,
            'route_key'        => $record->route_key,
            'locale'           => $record->locale,
            'title'            => $record->title,
            'description'      => $record->description,
            'og_image_file_id' => $record->og_image_file_id,
            'canonical_url'    => $record->canonical_url,
        ];
    }
}
