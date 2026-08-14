<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateComponent extends Model
{
    use HasFactory;

    protected $table = 'template_components';

    protected $guarded = [];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(VendorTemplate::class, 'template_id');
    }

}
