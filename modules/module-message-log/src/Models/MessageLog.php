<?php

namespace Modules\MessageLog\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int                 $id
 * @property string              $channel        email|line|sms|inapp
 * @property string|null         $template_key
 * @property string              $recipient
 * @property string|null         $subject
 * @property string|null         $body_preview
 * @property string              $status         sent|failed|retried
 * @property string|null         $error_message
 * @property int                 $retry_count
 * @property string|null         $related_type
 * @property int|null            $related_id
 * @property \Carbon\Carbon|null $sent_at
 * @property \Carbon\Carbon|null $attempted_at
 * @property \Carbon\Carbon      $created_at
 * @property \Carbon\Carbon      $updated_at
 */
class MessageLog extends Model
{
    protected $table = 'message_logs';

    protected $fillable = [
        'channel',
        'template_key',
        'recipient',
        'subject',
        'body_preview',
        'status',
        'error_message',
        'retry_count',
        'related_type',
        'related_id',
        'sent_at',
        'attempted_at',
    ];

    protected $casts = [
        'sent_at'      => 'datetime',
        'attempted_at' => 'datetime',
        'retry_count'  => 'integer',
        'related_id'   => 'integer',
    ];
}
