<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    /** Ch.23.2 state machine. */
    public const S_PENDING = 'pending';

    public const S_CONFIRMED = 'confirmed';

    public const S_CHECKED_IN = 'checked_in';

    public const S_COMPLETED = 'completed';

    public const S_CANCELLED = 'cancelled';

    public const S_NO_SHOW = 'no_show';

    protected $fillable = [
        'code', 'service_id', 'provider_id', 'user_id', 'status',
        'slot_start', 'slot_end',
        'contact_name', 'contact_phone', 'contact_email', 'note',
        'cancelled_at', 'cancellation_reason',
    ];

    protected $casts = [
        'slot_start' => 'datetime',
        'slot_end' => 'datetime',
        'cancelled_at' => 'datetime',
    ];
}
