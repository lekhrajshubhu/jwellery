<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryEngravingLine extends Model
{
    use HasFactory;

    protected $table = 'inventory_engraving_lines';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'line_index' => 'boolean',
            'engraving_characters' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function print(): BelongsTo
    {
        return $this->belongsTo(InventoryPrint::class, 'print_id');
    }

}
