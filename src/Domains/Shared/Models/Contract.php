<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    use HasFactory;

    protected $table = 'contracts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'validity' => 'datetime',
            'signature_date' => 'datetime',
            'contract_effective_date' => 'datetime',
            'deleted_at' => 'datetime',
            'company_id' => 'integer',
            'user_id' => 'integer',
            'witness1_id' => 'integer',
            'witness2_id' => 'integer',
            'witness3_id' => 'integer',
            'witness4_id' => 'integer',
            'company_authorize_id' => 'integer',
            'cover_letter_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function contractTemplate(): BelongsTo
    {
        return $this->belongsTo(ContractTemplate::class, 'contract_template_id');
    }

}
