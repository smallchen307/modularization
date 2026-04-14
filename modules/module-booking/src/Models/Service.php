<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'duration_minutes',
        'buffer_before_minutes', 'buffer_after_minutes',
        'price', 'max_capacity', 'is_active', 'sort',
    ];

    protected $casts = ['is_active' => 'boolean'];
}
