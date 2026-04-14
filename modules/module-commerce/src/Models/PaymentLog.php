<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model
{
    protected $fillable = [
        'order_id', 'provider', 'transaction_id', 'idempotency_key',
        'amount', 'status', 'raw_request', 'raw_response',
    ];

    protected $casts = [
        'raw_request' => 'array',
        'raw_response' => 'array',
    ];
}
