<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class POItem extends Model
{
    use HasFactory;

    protected $table = 'p_o_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_shipped' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'has_damaged' => 'boolean',
            'ship_date' => 'datetime',
            'inventory_added_date' => 'datetime',
            'life' => 'datetime',
            'deleted_at' => 'datetime',
            'received_by_table_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'estimate_price' => 'decimal:2',
            'actual_price' => 'decimal:2',
        ];
    }

    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class, 'inventory_id');
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(TaxMaster::class, 'tax_id');
    }

    public function vendorLocation(): BelongsTo
    {
        return $this->belongsTo(VendorLocation::class, 'vendor_location_id');
    }

    public function insuranceComp(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'insurance_comp_id');
    }

}
