<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LocationSpot extends Model
{
    use HasFactory;

    protected $table = 'location_spots';

    protected $guarded = [];
}
