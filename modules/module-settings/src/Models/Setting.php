<?php

namespace Modules\Settings\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a single key/value configuration entry.
 *
 * @property int         $id
 * @property string      $key
 * @property string|null $value
 * @property string      $type       string|int|float|bool|json
 * @property string|null $group
 * @property bool        $is_public
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'is_public',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];
}
