<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StateTax extends Model
{
    use HasFactory;

    protected $table = 'state_taxs';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_deleted' => 'boolean',
            'year' => 'date',
        ];
    }

}
