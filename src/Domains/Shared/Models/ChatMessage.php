<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    use HasFactory;

    protected $table = 'chat_messages';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_seen' => 'boolean',
            'seen_vendor' => 'boolean',
            'seen_client' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'is_sent' => 'boolean',
            'deleted_at' => 'datetime',
            'table_from_id' => 'integer',
            'table_to_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'assigned_to_table_id' => 'integer',
            'assigned_from_table_id' => 'integer',
            'assigned_from_table_name' => 'integer',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

}
