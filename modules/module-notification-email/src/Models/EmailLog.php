<?php

namespace Modules\Email\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int              $id
 * @property string|null      $template_slug
 * @property string           $to
 * @property string           $subject
 * @property string           $body_html_rendered
 * @property string           $status           pending|sent|failed
 * @property string|null      $error_message
 * @property \Carbon\Carbon|null $attempted_at
 * @property \Carbon\Carbon|null $sent_at
 * @property \Carbon\Carbon   $created_at
 * @property \Carbon\Carbon   $updated_at
 */
class EmailLog extends Model
{
    protected $table = 'email_logs';

    protected $fillable = [
        'template_slug',
        'to',
        'subject',
        'body_html_rendered',
        'status',
        'error_message',
        'attempted_at',
        'sent_at',
    ];

    protected $casts = [
        'attempted_at' => 'datetime',
        'sent_at'      => 'datetime',
    ];
}
