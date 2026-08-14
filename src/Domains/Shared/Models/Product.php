<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Systha\Jwellery\Domains\Auth\Models\Client;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $guarded = [];
    protected $with = ['thumbnail', 'images', 'offers', 'category', 'variants', 'inventories'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'is_subscription' => 'boolean',
            'is_available' => 'boolean',
            'is_checkoutproduct' => 'boolean',
            'deleted_at' => 'datetime',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'loyalty_points' => 'integer',
            'shipping_box_id' => 'integer',
            'unit_price' => 'decimal:2',
            'weight' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function category(): HasOne
    {
        return $this->hasOne(ProductCategory::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class)->where('is_deleted', 0);
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class, 'inventory_id')->where('is_deleted', 0);
    }

    public function thumbnail(): MorphOne
    {
        return $this->morphOne(EcommFile::class, 'ecomm_fileable', 'table_name', 'table_id')
            ->where(['type' => 'thumbnail', 'is_deleted' => 0]);
    }

    public function images(): MorphMany
    {
        return $this->morphMany(EcommFile::class, 'ecomm_fileable', 'table_name', 'table_id')
            ->where(['type' => 'attachment', 'is_deleted' => 0]);
    }

    public function gallery(): MorphMany
    {
        return $this->morphMany(EcommFile::class, 'ecomm_fileable', 'table_name', 'table_id')
            ->where(['image_types' => 'gallery', 'is_deleted' => 0]);
    }

    public function features(): HasMany
    {
        return $this->hasMany(ProductFeature::class)->where('is_deleted', 0);
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable', 'table_name', 'table_id')
            ->where('is_deleted', 0)
            ->where('parent_id', null);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(ProductRating::class, 'product_id', 'id')->where('is_deleted', 0);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(ProductFaq::class, 'product_id', 'id')->where('is_deleted', 0);
    }

    public function faqs(): MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable', 'table', 'table_id')->where('is_deleted', 0);
    }

    public function offers(): BelongsToMany
    {
        return $this->belongsToMany(Offer::class, 'offer_products', 'product_id', 'offer_id', 'id', 'id');
    }

    public function getMorphClass()
    {
        return 'products';
    }

}
