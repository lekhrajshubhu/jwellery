<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $table = 'purchase_orders';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_shipped' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'shipped_date' => 'datetime',
            'estimate_delivery_date' => 'datetime',
            'requested_by_table_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'bill_id' => 'integer',
            'shipping_charge' => 'decimal:2',
        ];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(YearClosing::class, 'year_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'supplier_id');
    }

    public function approved(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'approved_id');
    }

    public function requested(): BelongsTo
    {
        return $this->belongsTo(\Systha\Jwellery\Domains\Auth\Models\Client::class, 'requested_id');
    }

}
