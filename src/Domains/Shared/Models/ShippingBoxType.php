<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingBoxType extends Model
{
    use HasFactory;

    protected $table = 'shipping_box_types';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'priority' => 'integer',
            'length' => 'decimal:2',
            'height' => 'decimal:2',
            'width' => 'decimal:2',
            'max_weight' => 'decimal:2',
        ];
    }

}
