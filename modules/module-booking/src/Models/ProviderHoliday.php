<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;

class ProviderHoliday extends Model
{
    protected $fillable = ['provider_id', 'date', 'reason'];

    protected $casts = ['date' => 'date'];
}
