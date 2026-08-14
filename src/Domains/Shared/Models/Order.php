<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'charge_tax' => 'boolean',
            'use_utensil' => 'boolean',
            'vendor_order_email' => 'boolean',
            'is_active' => 'boolean',
            'is_pos' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'vendor_id' => 'integer',
            'event_id' => 'integer',
            'location_id' => 'integer',
            'vendorclient_id' => 'integer',
            'week' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'subscription_id' => 'integer',
            'package_amount' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'pickup_charge' => 'decimal:2',
            'delivery_appartment' => 'decimal:2',
            'pickup_appartment' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(\Systha\Jwellery\Domains\Auth\Models\Client::class, 'client_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function billingAddr(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'billing_addr_id');
    }

    public function shippingAddr(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'shipping_addr_id');
    }

    public function deliveryAddr(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'delivery_addr_id');
    }

    public function pickupAddr(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'pickup_addr_id');
    }

}
