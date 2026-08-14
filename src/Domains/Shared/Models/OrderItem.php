<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'request_print_pack' => 'boolean',
            'is_addon' => 'boolean',
            'is_refund' => 'boolean',
            'is_extension' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'is_shipped' => 'boolean',
            'is_verified' => 'boolean',
            'is_subscription' => 'boolean',
            'deleted_at' => 'datetime',
            'vendor_id' => 'integer',
            'menu_item_id' => 'integer',
            'inv_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'shipping_cost_cents' => 'integer',
            'item_price' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class, 'inventory_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'verified_by');
    }

    public function featureItems(): HasMany
    {
        return $this->hasMany(OrderItemFeature::class, 'order_item_id', 'id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(OrderVariant::class, 'order_id', 'order_id')
            ->where('item_id', $this->menu_item_id);
    }

    public function varients(): HasMany
    {
        return $this->hasMany(OrderVariant::class, 'order_item_id', 'id')
            ->with('variantItem');
    }

}
