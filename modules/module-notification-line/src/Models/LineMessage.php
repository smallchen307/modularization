<?php

namespace Modules\Line\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

/**
 * @property int              $id
 * @property int|null         $recipient_user_id
 * @property string           $recipient_line_id
 * @property string           $message
 * @property string           $status            pending|sent|failed
 * @property string|null      $error_message
 * @property int|null         $http_status
 * @property \Carbon\Carbon|null $attempted_at
 * @property \Carbon\Carbon|null $sent_at
 * @property \Carbon\Carbon   $created_at
 * @property \Carbon\Carbon   $updated_at
 */
class LineMessage extends Model
{
    protected $table = 'line_messages';

    protected $fillable = [
        'recipient_user_id',
        'recipient_line_id',
        'message',
        'status',
        'error_message',
        'http_status',
        'attempted_at',
        'sent_at',
    ];

    protected $casts = [
        'attempted_at' => 'datetime',
        'sent_at'      => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }
}
