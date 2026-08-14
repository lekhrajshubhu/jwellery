<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractTemplateFooterItem extends Model
{
    use HasFactory;

    protected $table = 'contract_template_footer_items';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'seq_no' => 'integer',
            'parent_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function footer(): BelongsTo
    {
        return $this->belongsTo(ContractTemplateFooter::class, 'footer_id');
    }

}
