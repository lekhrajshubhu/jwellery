<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Journal extends Model
{
    use HasFactory;

    protected $table = 'journals';

    protected $guarded = [];
    protected $with = ['transactions', 'approvedUser', 'preparedUser', 'approvedVendor', 'preparedVendor'];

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

    public function approvedUser(): BelongsTo
    {
        return $this->approvedBy();
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function vendorc(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendorc_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(JournalTransaction::class, 'journal_id');
    }

    public function preparedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userc_id');
    }

    public function approvedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'approved_by_table_id');
    }

    public function preparedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendorc_id');
    }

    public function owner()
    {
        switch ($this->attributes['table'] ?? null) {
            case 'bills':
                return $this->belongsTo(Bill::class, 'table_id', 'id');
            case 'invoice_heads':
                return $this->belongsTo(InvoiceHead::class, 'table_id', 'id');
            case 'payments':
                return $this->belongsTo(Payment::class, 'table_id', 'id');
            default:
                return $this->morphTo('journalable', 'table', 'table_id');
        }
    }

    public function hasOwner(): bool
    {
        return (bool) $this->owner;
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'table_id', 'id')->where('table', 'bills');
    }

}
