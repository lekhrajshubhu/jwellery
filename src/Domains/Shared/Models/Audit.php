<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Audit extends Model
{
    use HasFactory;

    protected $table = 'audits';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'userc_date' => 'date',
            'table_id' => 'integer',
            'userc_id' => 'integer',
            'related_id' => 'integer',
        ];
    }

}
