<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReview extends Model
{
    use HasFactory;

    protected $table = 'order_reviews';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_review_sent' => 'boolean',
            'is_reply' => 'boolean',
            'is_sms' => 'boolean',
            'is_email' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'running_date' => 'datetime',
            'last_sent_date' => 'datetime',
            'deleted_at' => 'datetime',
            'table_id' => 'integer',
            'sent_count' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

}
