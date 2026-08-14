<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Systha\Jwellery\Domains\Shared\Models\Contact;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'order_id' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(YearClosing::class, 'year_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(InvoiceHead::class, 'invoice_id');
    }

    public function dailyDenomination(): BelongsTo
    {
        return $this->belongsTo(DailyCashDenomination::class, 'daily_denomination_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'staff_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userc_id', 'id')->where('is_deleted', 0);
    }

    public function journal(): MorphOne
    {
        return $this->morphOne(Journal::class, 'journable', 'table', 'table_id')
            ->where('is_deleted', 0);
    }

}
