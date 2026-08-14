<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillPay extends Model
{
    use HasFactory;

    protected $table = 'bill_pays';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'date' => 'date',
            'deleted_at' => 'datetime',
            'transaction_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function accountSubHeadItems(): BelongsTo
    {
        return $this->belongsTo(AccountSubHeadItem::class, 'account_sub_head_items');
    }

    public function payToMember(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pay_to_member_id');
    }

    public function payToAccount(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'pay_to_account_id');
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class, 'bill_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(InvoiceHead::class, 'invoice_id');
    }

    public function cashMaster(): BelongsTo
    {
        return $this->belongsTo(CashMaster::class, 'cash_master_id');
    }

    public function bankMaster(): BelongsTo
    {
        return $this->belongsTo(BankMaster::class, 'bank_master_id');
    }

}
