<?php

namespace Modules\I18n\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stores a single translated string keyed by (locale, namespace, key).
 * When translatable_type/id are null the row is a global translation.
 * When set, the row is bound to a specific Eloquent model instance.
 *
 * @property int         $id
 * @property string|null $translatable_type
 * @property int|null    $translatable_id
 * @property string      $locale
 * @property string      $namespace
 * @property string      $key
 * @property string      $value
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Translation extends Model
{
    /** Supported locales — single source of truth for this module. */
    public const SUPPORTED_LOCALES = ['zh-TW', 'zh-CN', 'en'];

    /** Default locale per spec Ch.7.14. */
    public const DEFAULT_LOCALE = 'zh-TW';

    protected $table = 'translations';

    protected $fillable = [
        'translatable_type',
        'translatable_id',
        'locale',
        'namespace',
        'key',
        'value',
    ];
}
