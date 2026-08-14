<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    use HasFactory;

    protected $table = 'inventories';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'engraving_piece' => 'boolean',
            'lines_with_fingerprint' => 'boolean',
            'is_ring' => 'boolean',
            'is_bail' => 'boolean',
            'is_keyring' => 'boolean',
            'can_birthstone' => 'boolean',
            'can_bracelet' => 'boolean',
            'can_chain' => 'boolean',
            'has_prints' => 'boolean',
            'requires_bail' => 'boolean',
            'pendant' => 'boolean',
            'is_unq' => 'boolean',
            'deleted_at' => 'datetime',
            'vendor_id' => 'integer',
            'quantity' => 'integer',
            'available' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'serial_number' => 'integer',
            'loyalty_points' => 'integer',
            'api_product_id' => 'integer',
            'amount' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'retail_price' => 'decimal:2',
            'weight' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class, 'variant_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(VendorLocation::class, 'location_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'supplier_id');
    }

}
