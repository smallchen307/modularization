<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderSchedule extends Model
{
    protected $fillable = ['provider_id', 'day_of_week', 'start_time', 'end_time', 'is_available'];

    protected $casts = ['is_available' => 'boolean'];
}
