<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorAvailableTimeslot extends Model
{
    use HasFactory;

    protected $table = 'vendor_available_timeslots';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_booked' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'date' => 'date',
            'deleted_at' => 'datetime',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function vendorAvailability(): BelongsTo
    {
        return $this->belongsTo(VendorAvailability::class, 'vendor_availability_id');
    }

}
