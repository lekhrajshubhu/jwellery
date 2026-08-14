<?php

namespace Systha\Jwellery\Domains\Auth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Client extends Authenticatable implements JWTSubject
{
    use HasFactory;

    protected $table = 'clients';

    protected $attributes = [
        'store_type' => 'ri',
    ];

    protected $fillable = [
        'user_id',
        'salutation',
        'fname',
        'mname',
        'lname',
        'email',
        'phone_no',
        'pos_id',
        'pos_location_id',
        'pos_reader_id',
        'sex',
        'dob',
        'designation',
        'employee_type',
        'status',
        'company_id',
        'company_name',
        'acc_no',
        'payment_type',
        'discount',
        'vendor_id',
        'contract_template_id',
        'is_employee',
        'state',
        'password',
        'session_id',
        'is_consignor',
        'is_agency',
        'is_active',
        'is_setup',
        'is_deleted',
        'userc_id',
        'useru_id',
        'userd_id',
        'deleted_at',
        'alt_name',
        'use_alternate_name',
        'stripe_customer_id',
        'client_type',
        'store_type',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'dob' => 'date',
            'deleted_at' => 'datetime',
            'discount' => 'decimal:2',
            'is_employee' => 'boolean',
            'is_consignor' => 'boolean',
            'is_agency' => 'boolean',
            'is_active' => 'boolean',
            'is_setup' => 'boolean',
            'is_deleted' => 'boolean',
            'use_alternate_name' => 'boolean',
            'user_id' => 'integer',
            'company_id' => 'integer',
            'acc_no' => 'integer',
            'vendor_id' => 'integer',
            'contract_template_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['fname'] = $value;
    }

    public function getNameAttribute(): string
    {
        $parts = array_filter([
            $this->fname ?? null,
            $this->mname ?? null,
            $this->lname ?? null,
        ]);

        return trim(implode(' ', $parts));
    }

    public function getFullNameAttribute(): string
    {
        return $this->name;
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

    public function company(): HasOne
    {
        return $this->hasOne(Company::class, 'id', 'company_id')->where('is_deleted', 0);
    }

    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class, 'id', 'vendor_id')->where('is_deleted', 0);
    }

    public function image(): MorphOne
    {
        return $this->morphOne(EcommFile::class, 'fileable', 'table_name', 'table_id')
            ->where('type', 'profile');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(EcommFile::class, 'fileable', 'table_name', 'table_id')
            ->where('type', 'attachment');
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable', 'table', 'table_id')
            ->where('is_deleted', 0)
            ->latest('updated_at');
    }

    public function basicAddr(): MorphOne
    {
        return $this->morphOne(Address::class, 'addressable', 'table', 'table_id')
            ->where('is_deleted', 0);
    }

    public function defaultAddress(): MorphOne
    {
        return $this->morphOne(Address::class, 'addressable', 'table', 'table_id')
            ->where([
                'is_deleted' => 0,
                'is_default' => 1,
            ]);
    }

    public function contact(): MorphOne
    {
        return $this->morphOne(Contact::class, 'contactable', 'table', 'table_id')
            ->where('is_deleted', 0);
    }

    public function comm_preferences(): BelongsToMany
    {
        return $this->belongsToMany(Lookup::class, 'client_communication_preferences', 'client_id', 'comm_preference_id')
            ->where('lookups.is_deleted', 0);
    }

    public function paymentProfiles(): HasMany
    {
        return $this->hasMany(CustomerPaymentProfile::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'client_id', 'id')->where('is_deleted', 0);
    }

    public function position(): HasOne
    {
        return $this->hasOne(MemberPosition::class, 'client_id', 'id')->where('is_deleted', 0);
    }

    public function membership(): HasOne
    {
        return $this->hasOne(ClientMembership::class, 'client_id', 'id')->where('is_deleted', 0);
    }
    
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        $issuer = config('jwellery.jwt.issuer');

        return is_string($issuer) && $issuer !== ''
            ? ['iss' => $issuer]
            : [];
    }

    public function getMorphClass()
    {
        return 'clients';
    }
}
