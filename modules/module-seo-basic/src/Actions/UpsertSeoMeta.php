<?php

namespace Modules\Seo\Actions;

use App\Core\EventBus;
use Modules\Seo\Models\SeoMeta;

class UpsertSeoMeta
{
    /**
     * Create or update a seo_meta row for the given route key + locale.
     * Emits seo.updated only when at least one attribute actually changed.
     */
    public function handle(string $routeKey, array $data): SeoMeta
    {
        $locale = $data['locale'] ?? SeoMeta::DEFAULT_LOCALE;

        /** @var SeoMeta|null $existing */
        $existing = SeoMeta::byRouteKey($routeKey, $locale)->first();

        if ($existing === null) {
            $record = SeoMeta::create(array_merge($data, [
                'route_key' => $routeKey,
                'locale'    => $locale,
            ]));

            EventBus::emit('seo.updated', [
                'seo_meta_id' => $record->id,
                'route_key'   => $routeKey,
                'locale'      => $locale,
                'action'      => 'created',
            ]);

            return $record;
        }

        // Build only the attributes that are present in the payload.
        $fillable = collect($data)
            ->only(['title', 'description', 'og_image_file_id', 'canonical_url'])
            ->all();

        $existing->fill($fillable);

        $dirty = $existing->isDirty();

        $existing->save();

        if ($dirty) {
            EventBus::emit('seo.updated', [
                'seo_meta_id' => $existing->id,
                'route_key'   => $routeKey,
                'locale'      => $locale,
                'action'      => 'updated',
            ]);
        }

        return $existing;
    }
}
