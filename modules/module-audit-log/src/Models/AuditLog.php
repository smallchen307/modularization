<?php

namespace Modules\AuditLog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int         $id
 * @property int|null    $user_id
 * @property string      $action          create|update|delete|transition|other
 * @property string      $resource_type
 * @property int|null    $resource_id
 * @property array|null  $changes         {before:{}, after:{}}
 * @property string|null $ip
 * @property string|null $user_agent
 * @property string      $event_name
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'action',
        'resource_type',
        'resource_id',
        'changes',
        'ip',
        'user_agent',
        'event_name',
    ];

    protected $casts = [
        'changes'     => 'array',
        'user_id'     => 'integer',
        'resource_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
