<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LocationBooking extends Model
{
    use HasFactory;

    protected $table = 'location_bookings';

    protected $guarded = [];
}
