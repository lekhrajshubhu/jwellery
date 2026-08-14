<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorComponentPost extends Model
{
    use HasFactory;

    protected $table = 'vendor_component_posts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'likes' => 'integer',
            'comments' => 'integer',
            'seq_no' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'vendor_template_id' => 'integer',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(FrontendMenu::class, 'page_id');
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(VendorMenuComponent::class, 'component_id');
    }

}
