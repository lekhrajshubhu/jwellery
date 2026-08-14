<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Offer extends Model
{
    use HasFactory;

    protected $table = 'offers';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_percentage' => 'boolean',
            'is_plan' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'offer_value' => 'integer',
            'seq' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function vendorTemplate(): BelongsTo
    {
        return $this->belongsTo(VendorTemplate::class, 'vendor_template_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

}
