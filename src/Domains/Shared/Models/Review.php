<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    protected $table = 'reviews';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'table_id' => 'integer',
            'reviewer_id' => 'integer',
            'likes' => 'integer',
            'stars' => 'integer',
            'upvotes' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'parent_id' => 'integer',
            'reviewer_table_id' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(VendorTemplate::class, 'template_id');
    }

}
