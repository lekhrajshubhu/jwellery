<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientMoneyChange extends Model
{
    use HasFactory;

    protected $table = 'client_money_changes';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'deno_in' => 'boolean',
            'is_closed' => 'boolean',
            'deno_money' => 'integer',
            'count' => 'integer',
            'staff_id' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

}
