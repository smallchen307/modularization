<?php

namespace Modules\Inapp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'inapp_notifications';

    protected $fillable = [
        'user_id',
        'title',
        'body',
        'type',
        'link',
        'related_type',
        'related_id',
        'read_at',
    ];

    protected $casts = [
        'read_at'    => 'datetime',
        'related_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
