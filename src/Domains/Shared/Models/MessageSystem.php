<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageSystem extends Model
{
    use HasFactory;

    protected $table = 'message_systems';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'read_at' => 'datetime',
            'deleted_at' => 'datetime',
            'parent_id' => 'integer',
            'sender_id' => 'integer',
            'receiver_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'table_id' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(\Systha\Jwellery\Domains\Auth\Models\Client::class, 'client_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

}
