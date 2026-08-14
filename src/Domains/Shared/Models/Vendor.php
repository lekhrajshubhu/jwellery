<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Address;

class Vendor extends Model
{
    use HasFactory;

    protected $table = 'vendors';

    protected $guarded = [];
    protected $with = ['defaultPaymentCredential', 'salesTax', 'paymentCredentials'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'company_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): MorphOne
    {
        return $this->morphOne(Contact::class, 'contactable', 'table', 'table_id');
    }

    public function contacts(): MorphMany
    {
        return $this->morphMany(Contact::class, 'contactable', 'table', 'table_id')
            ->where('contacts.is_deleted', 0);
    }

    public function address(): MorphOne
    {
        return $this->morphOne(Address::class, 'addressable', 'table', 'table_id')
            ->where('address_type', 'Primary');
    }

    public function addresses(): MorphMany
    {
        return $this->morphMany(Address::class, 'addressable', 'table', 'table_id')
            ->where('is_deleted', 0);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(EcommFile::class, 'table', 'table_name', 'table_id')
            ->where('ecomm_files.is_deleted', 0);
    }

    public function menus(): HasMany
    {
        return $this->hasMany(FrontendMenu::class)->where('is_deleted', 0);
    }

    public function adminMenus(): HasMany
    {
        return $this->hasMany(VendorAdminMenu::class, 'vendor_id', 'id')->where('is_deleted', 0);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(VendorSchedule::class, 'vendor_id');
    }

    public function salesTax(): HasOne
    {
        return $this->hasOne(TaxMaster::class, 'vendor_id', 'id')
            ->where('tax_code', 'sales_tax')
            ->where('is_deleted', 0);
    }

    public function frontendMenus(): HasMany
    {
        return $this->hasMany(FrontendMenu::class, 'vendor_id', 'id')
            ->where(['is_active' => true, 'is_deleted' => false])
            ->orderBy('seq_no');
    }

    public function templates(): HasMany
    {
        return $this->hasMany(VendorTemplate::class)->where('is_deleted', 0);
    }

    public function vendorClientLocations(): HasMany
    {
        return $this->hasMany(VendorclientLocation::class)->where('is_deleted', 0);
    }

    public function subscription(): MorphOne
    {
        return $this->morphOne(Subscription::class, 'subscribable', 'table_name', 'table_id')
            ->where('is_active', 1)
            ->where('is_deleted', 0);
    }

    public function defaultPaymentCredential(): HasOne
    {
        return $this->hasOne(VendorPaymentCredential::class, 'vendor_id', 'id')
            ->where('is_default', 1)
            ->where('is_deleted', 0);
    }

    public function paymentCredentials(): HasMany
    {
        return $this->hasMany(VendorPaymentCredential::class, 'vendor_id', 'id')
            ->where('status', 'publish')
            ->where('is_deleted', 0);
    }

}
