<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Migration extends Model
{
    use HasFactory;

    protected $table = 'migrations';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'batch' => 'integer',
        ];
    }

}
