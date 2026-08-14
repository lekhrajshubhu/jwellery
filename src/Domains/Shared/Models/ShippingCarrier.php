<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingCarrier extends Model
{
    use HasFactory;

    protected $table = 'shipping_carriers';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'vendor_id' => 'integer',
        ];
    }

}
