<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryPrint extends Model
{
    use HasFactory;

    protected $table = 'inventory_prints';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'print_index' => 'boolean',
            'lines' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function inv(): BelongsTo
    {
        return $this->belongsTo(Inventory::class, 'inv_id');
    }

}
