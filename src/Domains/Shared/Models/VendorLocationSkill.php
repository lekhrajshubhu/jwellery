<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorLocationSkill extends Model
{
    use HasFactory;

    protected $table = 'vendor_location_skills';

    protected $guarded = [];

    public function location(): BelongsTo
    {
        return $this->belongsTo(VendorLocation::class, 'location_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Lookup::class, 'skill_id');
    }

}
