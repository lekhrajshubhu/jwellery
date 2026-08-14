<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductFaq extends Model
{
    use HasFactory;

    protected $table = 'product_faqs';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_answered' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'answered_at' => 'datetime',
            'deleted_at' => 'datetime',
            'product_id' => 'integer',
            'question_by_table_id' => 'integer',
            'answered_by_table_id' => 'integer',
            'upvotes' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

}
