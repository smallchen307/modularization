<?php

namespace Modules\FormBuilder\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int         $id
 * @property string      $form_key    Unique slug: lowercase alphanumeric + dash/underscore
 * @property string      $name
 * @property string|null $description
 * @property bool        $is_active
 * @property string|null $redirect_url
 * @property array|null  $notification_emails
 * @property int|null    $created_by
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class FormDefinition extends Model
{
    protected $table = 'form_definitions';

    protected $fillable = [
        'form_key',
        'name',
        'description',
        'is_active',
        'redirect_url',
        'notification_emails',
        'created_by',
    ];

    protected $casts = [
        'is_active'           => 'boolean',
        'notification_emails' => 'array',
    ];

    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class, 'form_id')->orderBy('sort');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
