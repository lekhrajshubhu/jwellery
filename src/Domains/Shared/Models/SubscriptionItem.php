<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionItem extends Model
{
    use HasFactory;

    protected $table = 'subscription_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_on_trial' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'trial_ends_at' => 'datetime',
            'deleted_at' => 'datetime',
            'quantity' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'total_amount' => 'decimal:2',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

}
