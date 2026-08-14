<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cache extends Model
{
    use HasFactory;

    protected $table = 'cache';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expiration' => 'integer',
        ];
    }

}
