<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use HasFactory;

    protected $table = 'addresses';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_present' => 'boolean',
            'is_temp' => 'boolean',
            'is_per' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'deleted_at' => 'datetime',
            'table_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

}
