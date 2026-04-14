<?php

namespace Modules\Workflow\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowTransitionHistory extends Model
{
    protected $fillable = [
        'resource_type', 'resource_id', 'state_field',
        'from_status', 'to_status', 'transition_label',
        'comment', 'meta', 'transitioned_by', 'transition_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'transition_at' => 'datetime',
    ];
}
