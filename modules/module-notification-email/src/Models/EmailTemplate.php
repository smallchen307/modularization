<?php

namespace Modules\Email\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int         $id
 * @property string      $slug
 * @property string      $name
 * @property string      $subject
 * @property string      $body_html
 * @property array|null  $variables
 * @property bool        $is_active
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class EmailTemplate extends Model
{
    protected $table = 'email_templates';

    protected $fillable = [
        'slug',
        'name',
        'subject',
        'body_html',
        'variables',
        'is_active',
    ];

    protected $casts = [
        'variables' => 'array',
        'is_active' => 'boolean',
    ];
}
