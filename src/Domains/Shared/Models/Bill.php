<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;

class Bill extends Model
{
    use HasFactory;

    protected $table = 'bills';

    protected $guarded = [];

    protected static function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'bills' => static::class,
        ]);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'bill_date' => 'date',
            'deleted_at' => 'datetime',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'table_id' => 'integer',
            'invoice_id' => 'integer',
            'payment_id' => 'integer',
        ];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(YearClosing::class, 'year_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'account_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function accountHead(): BelongsTo
    {
        return $this->belongsTo(AccountSubHeadItem::class, 'account_head');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable', 'table_name', 'table_id');
    }

    public function payment(): HasMany
    {
        return $this->hasMany(BillPay::class, 'bill_id');
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

}
