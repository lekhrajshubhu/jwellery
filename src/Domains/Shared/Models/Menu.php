<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'menus';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_sidebar' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'userc_date' => 'date',
            'useru_date' => 'date',
            'deleted_at' => 'datetime',
            'parent_id' => 'integer',
            'seq' => 'integer',
            'sidebar_seq' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

}
