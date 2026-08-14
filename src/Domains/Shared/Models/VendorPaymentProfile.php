<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPaymentProfile extends Model
{
    use HasFactory;

    protected $table = 'vendor_payment_profiles';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'expiry' => 'date',
            'deleted_at' => 'datetime',
            'profile_id' => 'integer',
            'payment_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

}
