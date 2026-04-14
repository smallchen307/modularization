<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'variant_id',
        'product_name', 'variant_name', 'price', 'qty', 'subtotal',
    ];
}
