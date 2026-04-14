<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** Ch.23.1 state machine. */
    public const S_DRAFT = 'draft';

    public const S_PENDING_PAYMENT = 'pending_payment';

    public const S_PAID = 'paid';

    public const S_PROCESSING = 'processing';

    public const S_SHIPPED = 'shipped';

    public const S_COMPLETED = 'completed';

    public const S_CANCELLED = 'cancelled';

    public const S_REFUNDED = 'refunded';

    protected $fillable = [
        'code', 'user_id', 'status', 'subtotal', 'discount', 'shipping_fee', 'total',
        'promo_code_id', 'recipient_name', 'recipient_phone', 'postal_code',
        'city', 'district', 'address_line', 'note',
        'paid_at', 'shipped_at', 'completed_at', 'cancelled_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
