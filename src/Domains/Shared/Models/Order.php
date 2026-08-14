<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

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

    public function detail(): HasOne
    {
        return $this->hasOne(OrderDetail::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id', 'id');
    }

    public function location_commission(): BelongsTo
    {
        return $this->belongsTo(VendorclientLocation::class, 'location_id', 'id')
            ->where('is_deleted', 0);
    }

    public function storeAddr(): HasOne
    {
        return $this->hasOne(Address::class, 'id', 'location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderByDesc('id');
    }

    public function addOnItems(): HasMany
    {
        return $this->hasMany(OrderItem::class)->where('is_addon', 1);
    }

    public function communication(): HasOne
    {
        return $this->hasOne(OrderCommunication::class);
    }

    public function Payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function invoices(): MorphMany
    {
        return $this->morphMany(InvoiceHead::class, 'table', 'table_name', 'table_id')
            ->where('is_deleted', 0);
    }

    public function invoice(): MorphOne
    {
        return $this->morphOne(InvoiceHead::class, 'table', 'table_name', 'table_id')
            ->where('is_deleted', 0);
    }

    public function drInvoices(): HasMany
    {
        return $this->hasMany(InvoiceHead::class)->where('type', 'debit')->where('is_deleted', 0);
    }

    public function crInvoices(): HasMany
    {
        return $this->hasMany(InvoiceHead::class)->where('type', 'credit')->where('is_deleted', 0);
    }

    public function discount(): HasOne
    {
        return $this->hasOne(OrderDiscount::class);
    }

    public function sms(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'table_id', 'id')
            ->where('table', 'Order')
            ->where('is_deleted', 0)
            ->latest('updated_at');
    }

    public function deliverySignature(): HasOne
    {
        return $this->hasOne(SignatureLog::class, 'order_id', 'id')
            ->where('type', 'Delivery')
            ->where('is_deleted', 0);
    }

    public function pickupSignature(): HasOne
    {
        return $this->hasOne(SignatureLog::class, 'order_id', 'id')
            ->where('type', 'Pickup')
            ->where('is_deleted', 0);
    }

    public function tax(): HasOne
    {
        return $this->hasOne(OrderTax::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'order_id', 'id')->where('is_deleted', 0);
    }

    public function vendorLocation(): BelongsTo
    {
        return $this->belongsTo(VendorclientLocation::class, 'location_id', 'id')
            ->where('is_deleted', 0);
    }

    public function messages(): MorphMany
    {
        return $this->morphMany(MessageSystem::class, 'message_systemable', 'table_name', 'table_id')
            ->where('is_deleted', 0);
    }

}
