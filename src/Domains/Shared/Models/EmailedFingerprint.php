<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailedFingerprint extends Model
{
    use HasFactory;

    protected $table = 'emailed_fingerprints';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_deleted' => 'boolean',
        ];
    }

}
