<?php

namespace Modules\Invoice\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceAllowance extends Model
{
    protected $fillable = [
        'invoice_id', 'amount', 'reason',
        'provider_allowance_id', 'raw_response',
    ];

    protected $casts = ['raw_response' => 'array'];
}
