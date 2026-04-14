<?php

namespace Modules\I18n\Http\Controllers;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\I18n\Actions\DeleteTranslation;
use Modules\I18n\Actions\UpsertTranslation;
use Modules\I18n\Http\Requests\TranslationRequest;
use Modules\I18n\Models\Translation;

class TranslationController extends Controller
{
    /**
     * Public endpoint — returns translations for a given locale and namespace.
     * Falls back to DEFAULT_LOCALE when an unsupported locale is requested.
     */
    public function publicList(Request $request): JsonResponse
    {
        $requested = $request->query('locale', Translation::DEFAULT_LOCALE);
        $locale    = in_array($requested, Translation::SUPPORTED_LOCALES, true)
            ? $requested
            : Translation::DEFAULT_LOCALE;

        $namespace = $request->query('namespace', 'common');

        $items = Translation::where('locale', $locale)
            ->where('namespace', $namespace)
            ->whereNull('translatable_type')
            ->whereNull('translatable_id')
            ->orderBy('key')
            ->get();

        $payload = $items->map(fn (Translation $t) => [
            'key'   => $t->key,
            'value' => $t->value,
        ])->values()->all();

        $base           = ApiResponse::list($payload)->getData(true);
        $base['locale'] = $locale;

        return response()->json($base);
    }

    public function store(TranslationRequest $request): JsonResponse
    {
        $translation = (new UpsertTranslation)->handle(null, $request->validated());

        return ApiResponse::ok(['item' => $this->format($translation)]);
    }

    public function update(TranslationRequest $request, int $id): JsonResponse
    {
        $translation = (new UpsertTranslation)->handle($id, $request->validated());

        return ApiResponse::ok(['item' => $this->format($translation)]);
    }

    public function destroy(int $id): JsonResponse
    {
        (new DeleteTranslation)->handle($id);

        return ApiResponse::ok(['deleted' => true]);
    }

    private function format(Translation $t): array
    {
        return [
            'id'                => $t->id,
            'translatable_type' => $t->translatable_type,
            'translatable_id'   => $t->translatable_id,
            'locale'            => $t->locale,
            'namespace'         => $t->namespace,
            'key'               => $t->key,
            'value'             => $t->value,
        ];
    }
}
