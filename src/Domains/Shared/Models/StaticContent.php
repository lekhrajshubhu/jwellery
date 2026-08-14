<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaticContent extends Model
{
    use HasFactory;

    protected $table = 'static_contents';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_publish' => 'boolean',
            'is_draft' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'menu_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function vendorTemplate(): BelongsTo
    {
        return $this->belongsTo(FrontendMenu::class, 'vendor_template_id');
    }

    public function frontendMenu(): BelongsTo
    {
        return $this->belongsTo(FrontendMenu::class, 'frontend_menu_id');
    }

}
