<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    use HasFactory;

    protected $table = 'reminders';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_seen' => 'boolean',
            'is_sms' => 'boolean',
            'is_email' => 'boolean',
            'is_flash' => 'boolean',
            'is_firebase' => 'boolean',
            'is_completed' => 'boolean',
            'is_reminded_once' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'reminder_at' => 'datetime',
            'deleted_at' => 'datetime',
            'table_id' => 'integer',
            'related_table_id' => 'integer',
            'reminder_before' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

}
