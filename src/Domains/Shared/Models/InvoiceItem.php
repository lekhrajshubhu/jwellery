<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $table = 'invoice_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'vendor_id' => 'integer',
            'service_id' => 'integer',
            'inventory_id' => 'integer',
            'quantity' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function invoiceHead(): BelongsTo
    {
        return $this->belongsTo(InvoiceHead::class, 'invoice_head_id');
    }

}
