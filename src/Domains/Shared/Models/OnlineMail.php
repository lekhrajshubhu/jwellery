<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineMail extends Model
{
    use HasFactory;

    protected $table = 'online_mails';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_important' => 'boolean',
            'is_seen' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'message_date' => 'datetime',
            'deleted_at' => 'datetime',
            'user_id' => 'integer',
            'table_id' => 'integer',
            'replied_mail_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

}
