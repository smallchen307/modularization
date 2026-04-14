<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;

class BookingPolicy extends Model
{
    protected $fillable = ['name', 'cancel_before_hours', 'cancel_fee_percent', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public static function default(): self
    {
        return static::where('is_default', true)->firstOr(fn () => new self([
            'name' => 'default',
            'cancel_before_hours' => 24,
            'cancel_fee_percent' => 0,
            'is_default' => true,
        ]));
    }
}
