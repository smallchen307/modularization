<?php

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Represents an SEO metadata record keyed by route and locale.
 *
 * @property int         $id
 * @property string      $route_key
 * @property string|null $locale
 * @property string      $title
 * @property string|null $description
 * @property int|null    $og_image_file_id
 * @property string|null $canonical_url
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class SeoMeta extends Model
{
    /** Sentinel locale value used when no locale is specified. */
    public const DEFAULT_LOCALE = 'default';

    protected $table = 'seo_meta';

    protected $fillable = [
        'route_key',
        'locale',
        'title',
        'description',
        'og_image_file_id',
        'canonical_url',
    ];

    protected $casts = [
        'og_image_file_id' => 'integer',
    ];

    /**
     * Scope to find a record by route key and optional locale.
     * Null locale matches only rows where locale IS NULL.
     */
    public function scopeByRouteKey(Builder $query, string $key, ?string $locale = null): Builder
    {
        return $query->where('route_key', $key)
                     ->where('locale', $locale ?? self::DEFAULT_LOCALE);
    }
}
