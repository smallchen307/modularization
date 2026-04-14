<?php

namespace Modules\Form\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int              $id
 * @property int              $form_id
 * @property array            $data
 * @property string|null      $ip
 * @property string|null      $user_agent
 * @property int|null         $submitted_by
 * @property \Carbon\Carbon   $submitted_at
 */
class FormSubmission extends Model
{
    public $timestamps = false;

    protected $table = 'form_submissions';

    protected $fillable = [
        'form_id',
        'data',
        'ip',
        'user_agent',
        'submitted_by',
        'submitted_at',
    ];

    protected $casts = [
        'data'         => 'array',
        'submitted_at' => 'datetime',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }
}
