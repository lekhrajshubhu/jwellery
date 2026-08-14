<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    protected $table = 'subscriptions';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'on_trial' => 'boolean',
            'is_cancelled' => 'boolean',
            'is_expired' => 'boolean',
            'auto_renew' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'subscription_date' => 'datetime',
            'order_create_date' => 'datetime',
            'payment_create_date' => 'datetime',
            'trial_ends_at' => 'datetime',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'cancelled_date' => 'datetime',
            'deleted_at' => 'datetime',
            'table_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'convenience_fee' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(\Systha\Jwellery\Domains\Auth\Models\Client::class, 'client_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function refOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'ref_order_id');
    }

}
