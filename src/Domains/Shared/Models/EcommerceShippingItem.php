<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcommerceShippingItem extends Model
{
    use HasFactory;

    protected $table = 'ecommerce_shipping_items';

    protected $guarded = [];

    public function ecommerceShipping(): BelongsTo
    {
        return $this->belongsTo(EcommerceShipping::class, 'ecommerce_shipping_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

}
