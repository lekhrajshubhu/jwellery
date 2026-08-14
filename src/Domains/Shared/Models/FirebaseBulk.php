<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FirebaseBulk extends Model
{
    use HasFactory;

    protected $table = 'firebase_bulks';

    protected $guarded = [];
}
