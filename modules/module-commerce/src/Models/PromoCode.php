<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = [
        'code', 'type', 'value', 'min_order_amount',
        'max_uses', 'used_count', 'max_uses_per_user',
        'start_at', 'end_at', 'is_active',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function isValidNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $now = now();
        if ($this->start_at && $this->start_at->isFuture()) {
            return false;
        }
        if ($this->end_at && $this->end_at->isPast()) {
            return false;
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }

        return true;
    }

    public function discountFor(int $subtotal): int
    {
        if ($subtotal < ($this->min_order_amount ?? 0)) {
            return 0;
        }

        if ($this->type === 'fixed') {
            return min($subtotal, $this->value);
        }

        return (int) floor($subtotal * ($this->value / 100));
    }
}
