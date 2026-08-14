<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundPayment extends Model
{
    use HasFactory;

    protected $table = 'refund_payments';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_cashout' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'vendor_id' => 'integer',
            'order_id' => 'integer',
            'order_item_id' => 'integer',
            'order_return_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function dailyDenomination(): BelongsTo
    {
        return $this->belongsTo(DailyCashDenomination::class, 'daily_denomination_id');
    }

}
