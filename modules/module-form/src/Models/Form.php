<?php

namespace Modules\Form\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int              $id
 * @property string           $slug
 * @property string           $name
 * @property string|null      $description
 * @property array            $schema
 * @property array|null       $notify_emails
 * @property bool             $is_active
 * @property \Carbon\Carbon   $created_at
 * @property \Carbon\Carbon   $updated_at
 */
class Form extends Model
{
    protected $table = 'forms';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'schema',
        'notify_emails',
        'is_active',
    ];

    protected $casts = [
        'schema'        => 'array',
        'notify_emails' => 'array',
        'is_active'     => 'boolean',
    ];

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'form_id');
    }
}
