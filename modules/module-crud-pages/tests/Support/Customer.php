<?php

namespace Modules\Crud\Tests\Support;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'customers';

    protected $fillable = ['name', 'email', 'status'];
}
