<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MsgHead extends Model
{
    use HasFactory;

    protected $table = 'msg_heads';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'read_at' => 'datetime',
            'deleted_at' => 'datetime',
            'section_id' => 'integer',
            'sender_table_id' => 'integer',
            'receiver_table_id' => 'integer',
            'assigned_by_table_id' => 'integer',
            'assigned_to_table_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

}
