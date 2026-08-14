<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FoodMenuItem extends Model
{
    use HasFactory;

    protected $table = 'food_menu_items';

    protected $guarded = [];
}
