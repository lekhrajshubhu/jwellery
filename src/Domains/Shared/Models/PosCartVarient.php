<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosCartVarient extends Model
{
    use HasFactory;

    protected $table = 'pos_cart_varients';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'pos_cart_id' => 'integer',
        ];
    }

}
