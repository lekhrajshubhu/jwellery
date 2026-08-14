<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetalPriceAuditRun extends Model
{
    use HasFactory;

    protected $table = 'metal_price_audit_runs';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'run_date' => 'date',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'spot_timestamp' => 'datetime',
            'gold_usd_per_oz' => 'decimal:6',
            'silver_usd_per_oz' => 'decimal:6',
        ];
    }

}
