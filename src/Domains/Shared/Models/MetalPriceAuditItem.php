<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetalPriceAuditItem extends Model
{
    use HasFactory;

    protected $table = 'metal_price_audit_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'old_metal_market_per_dwt' => 'decimal:4',
            'new_metal_market_per_dwt' => 'decimal:4',
            'old_wholesale' => 'decimal:2',
            'new_wholesale' => 'decimal:2',
            'old_retail' => 'decimal:2',
            'new_retail' => 'decimal:2',
        ];
    }

    public function auditRun(): BelongsTo
    {
        return $this->belongsTo(MetalPriceAuditRun::class, 'audit_run_id');
    }

    public function metalItem(): BelongsTo
    {
        return $this->belongsTo(MetalItem::class, 'metal_item_id');
    }

}
