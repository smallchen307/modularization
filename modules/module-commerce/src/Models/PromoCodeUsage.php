<?php

namespace Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCodeUsage extends Model
{
    protected $fillable = ['promo_code_id', 'user_id', 'order_id'];
}
