<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FirebaseNotification extends Model
{
    use HasFactory;

    protected $table = 'firebase_notifications';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_sent' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'schedule_date' => 'datetime',
            'deleted_at' => 'datetime',
            'message_id' => 'integer',
            'table_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

}
