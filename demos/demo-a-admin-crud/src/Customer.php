<?php

namespace Demos\DemoAAdminCrud;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'note', 'status', 'avatar'];

    protected $casts = ['created_at' => 'datetime', 'updated_at' => 'datetime'];
}
