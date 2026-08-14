<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Journal extends Model
{
    use HasFactory;

    protected $table = 'journals';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'journal_date' => 'date',
            'deleted_at' => 'datetime',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'approved_by_table_id' => 'integer',
        ];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(YearClosing::class, 'year_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function vendorc(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendorc_id');
    }

}
