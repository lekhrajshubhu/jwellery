<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosCart extends Model
{
    use HasFactory;

    protected $table = 'pos_carts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'client_id' => 'integer',
        ];
    }

}
