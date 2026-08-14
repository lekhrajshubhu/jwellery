<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InvoiceHead extends Model
{
    use HasFactory;

    protected $table = 'invoice_heads';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_fully_paid' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'vendor_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(YearClosing::class, 'year_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(\Systha\Jwellery\Domains\Auth\Models\Client::class, 'client_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function order(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'table_name', 'table_id');
    }

    public function commission(): BelongsTo
    {
        return $this->belongsTo(CommissionReport::class, 'table_id', 'id')->where('is_deleted', 0);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function journal(): MorphOne
    {
        return $this->morphOne(Journal::class, 'journable', 'table', 'table_id')->where('is_deleted', 0);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'invoice_id');
    }

}
