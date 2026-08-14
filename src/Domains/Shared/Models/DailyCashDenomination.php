<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCashDenomination extends Model
{
    use HasFactory;

    protected $table = 'daily_cash_denominations';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_closed' => 'boolean',
            'deno_date' => 'date',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function assigned(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'assigned_id');
    }

}
