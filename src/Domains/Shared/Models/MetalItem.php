<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetalItem extends Model
{
    use HasFactory;

    protected $table = 'metal_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_bail' => 'boolean',
            'is_ring' => 'boolean',
            'requires_bail' => 'boolean',
            'engraving_piece' => 'boolean',
            'is_key_ring' => 'boolean',
            'can_birthstone' => 'boolean',
            'can_bracelet' => 'boolean',
            'can_chain' => 'boolean',
            'has_prints' => 'boolean',
            'pendent' => 'boolean',
            'finished_weight' => 'decimal:4',
            'metal_market_per_dwt' => 'decimal:4',
            'base_item_markup' => 'decimal:4',
            'material_loss_variable' => 'decimal:4',
            'wholesale_cost_per_dwt' => 'decimal:4',
            'base_item_wholesale_cost' => 'decimal:4',
            'base_assembly' => 'decimal:4',
            'addtnl_comp_cost' => 'decimal:4',
            'addtnl_assembly' => 'decimal:4',
            'bail_cost' => 'decimal:4',
            'bail_markup' => 'decimal:4',
            'wholesale_bail_cost' => 'decimal:4',
            'wholesale' => 'decimal:2',
            'retail' => 'decimal:2',
        ];
    }

}
