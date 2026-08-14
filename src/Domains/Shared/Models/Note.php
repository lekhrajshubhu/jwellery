<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    use HasFactory;

    protected $table = 'notes';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'todo_date' => 'date',
            'reminder_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'deleted_at' => 'datetime',
            'table_id' => 'integer',
            'note_type' => 'integer',
            'assigned_by' => 'integer',
            'assigned_to' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'vendor_id' => 'integer',
        ];
    }

}
