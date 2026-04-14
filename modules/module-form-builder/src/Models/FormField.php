<?php

namespace Modules\FormBuilder\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int         $id
 * @property int         $form_id
 * @property string      $field_key
 * @property string      $label
 * @property string      $type       text|email|phone|textarea|select|checkbox|radio|file|date|number
 * @property array|null  $options
 * @property bool        $is_required
 * @property int         $sort
 * @property array|null  $validation_rules
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class FormField extends Model
{
    public const TYPES = [
        'text', 'email', 'phone', 'textarea', 'select',
        'checkbox', 'radio', 'file', 'date', 'number',
    ];

    protected $table = 'form_fields';

    protected $fillable = [
        'form_id',
        'field_key',
        'label',
        'type',
        'options',
        'is_required',
        'sort',
        'validation_rules',
    ];

    protected $casts = [
        'options'          => 'array',
        'is_required'      => 'boolean',
        'sort'             => 'integer',
        'validation_rules' => 'array',
    ];

    public function formDefinition(): BelongsTo
    {
        return $this->belongsTo(FormDefinition::class, 'form_id');
    }
}
