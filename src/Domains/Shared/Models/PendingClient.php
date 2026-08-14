<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendingClient extends Model
{
    use HasFactory;

    protected $table = 'pending_clients';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'from_order' => 'boolean',
            'from_enquiry' => 'boolean',
            'is_deleted' => 'boolean',
            'is_closed' => 'boolean',
            'delivery_date' => 'date',
            'pickup_date' => 'date',
            'vendor_id' => 'integer',
            'event_id' => 'integer',
            'package_id' => 'integer',
            'order_id' => 'integer',
            'step' => 'integer',
            'assign_to' => 'integer',
        ];
    }

}
