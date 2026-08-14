<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPrintsEngraving extends Model
{
    use HasFactory;

    protected $table = 'order_prints_engravings';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'engraving_line_index' => 'integer',
        ];
    }

    public function orderPrint(): BelongsTo
    {
        return $this->belongsTo(OrderPrint::class, 'order_print_id');
    }

}
