<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorMenuComponent extends Model
{
    use HasFactory;

    protected $table = 'vendor_menu_components';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'seq_no' => 'integer',
        ];
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(VendorComponent::class, 'component_id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(FrontendMenu::class, 'page_id');
    }

    public function vendorTemplate(): BelongsTo
    {
        return $this->belongsTo(VendorTemplate::class, 'vendor_template_id');
    }

}
