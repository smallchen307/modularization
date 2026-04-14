<?php

namespace Modules\Tracking\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Represents a single tracking code snippet assigned to a page slot.
 *
 * @property int    $id
 * @property string $name
 * @property string $slot   One of: head-top, head-bottom, body-top, body-bottom
 * @property string $code   Raw HTML/script — stored as-is, never server-rendered
 * @property bool   $is_active
 * @property int    $sort
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class TrackingSlot extends Model
{
    /** Valid insertion positions per spec Ch.7.13 / FR-TRACK-003. */
    public const SLOTS = ['head-top', 'head-bottom', 'body-top', 'body-bottom'];

    protected $table = 'tracking_slots';

    protected $fillable = ['name', 'slot', 'code', 'is_active', 'sort'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort'      => 'integer',
    ];

    /** Active slots ordered by sort asc, id asc. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }
}
