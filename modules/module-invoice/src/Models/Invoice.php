<?php

namespace Modules\Invoice\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    /** Ch.23.3 invoice state machine. */
    public const S_PENDING = 'pending_issue';

    public const S_ISSUED = 'issued';

    public const S_VOIDED = 'voided';

    public const S_ALLOWANCE = 'allowance_created';

    /** FR-INVOICE-012: 7-day void window from Ch.29.2. */
    public const VOID_WINDOW_DAYS = 7;

    protected $fillable = [
        'order_id', 'invoice_number', 'status', 'provider',
        'invoice_type', 'carrier_type', 'carrier_id',
        'tax_id', 'company_name', 'donate_code',
        'amount', 'tax', 'provider_invoice_id',
        'raw_response', 'issue_attempts',
        'issued_at', 'voided_at',
    ];

    protected $casts = [
        'raw_response' => 'array',
        'issued_at' => 'datetime',
        'voided_at' => 'datetime',
    ];

    public function allowances(): HasMany
    {
        return $this->hasMany(InvoiceAllowance::class);
    }

    public function isWithinVoidWindow(): bool
    {
        if (! $this->issued_at) {
            return false;
        }

        return $this->issued_at->copy()->addDays(self::VOID_WINDOW_DAYS)->isFuture();
    }
}
