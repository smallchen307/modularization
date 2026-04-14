<?php

namespace Modules\I18n\Http\Controllers;

use App\Core\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\I18n\Actions\DeleteTranslation;
use Modules\I18n\Actions\UpsertTranslation;
use Modules\I18n\Http\Requests\TranslationRequest;
use Modules\I18n\Models\Translation;
use Modules\I18n\Services\LocaleResolver;

class TranslationController extends Controller
{
    public function __construct(private readonly LocaleResolver $resolver) {}

    /**
     * Ch.33.5 fallback: walk the chain (e.g. zh-TW -> zh-CN -> en) and coalesce
     * by key so a missing translation in the requested locale falls back to the
     * next available language; missing keys finally surface as the key itself.
     */
    public function publicList(Request $request): JsonResponse
    {
        $requested = $request->query('locale', Translation::DEFAULT_LOCALE);
        $chain = $this->resolver->resolve($requested);
        $resolvedLocale = in_array($requested, Translation::SUPPORTED_LOCALES, true)
            ? $requested
            : Translation::DEFAULT_LOCALE;

        $namespace = $request->query('namespace', 'common');

        $rows = Translation::query()
            ->where('namespace', $namespace)
            ->where('translatable_type', UpsertTranslation::GLOBAL_TYPE)
            ->where('translatable_id', UpsertTranslation::GLOBAL_ID)
            ->whereIn('locale', $chain)
            ->orderBy('key')
            ->get();

        $byKey = [];
        foreach ($chain as $locale) {
            foreach ($rows->where('locale', $locale) as $t) {
                if (! isset($byKey[$t->key])) {
                    $byKey[$t->key] = ['key' => $t->key, 'value' => $t->value, 'locale' => $t->locale];
                }
            }
        }

        $payload = array_values($byKey);
        $base = ApiResponse::list($payload)->getData(true);
        $base['locale'] = $resolvedLocale;
        $base['fallback_chain'] = $chain;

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
            'id' => $t->id,
            'translatable_type' => $t->translatable_type,
            'translatable_id' => $t->translatable_id,
            'locale' => $t->locale,
            'namespace' => $t->namespace,
            'key' => $t->key,
            'value' => $t->value,
        ];
    }
}
