<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionCart extends Model
{
    use HasFactory;

    protected $table = 'subscription_carts';

    protected $guarded = [];
}
