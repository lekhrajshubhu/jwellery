<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCashItem extends Model
{
    use HasFactory;

    protected $table = 'daily_cash_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'count' => 'integer',
        ];
    }

    public function dailyCashDenomination(): BelongsTo
    {
        return $this->belongsTo(DailyCashDenomination::class, 'daily_cash_denomination_id');
    }

}
