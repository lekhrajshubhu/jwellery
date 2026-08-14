<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shoppingcart extends Model
{
    use HasFactory;

    protected $table = 'shoppingcart';

    protected $guarded = [];

}
