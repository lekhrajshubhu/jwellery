<?php

namespace Systha\Jwellery\Domains\Auth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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

    public function address(): HasOne
    {
        return $this->hasOne(Address::class, 'table_id')
            ->where('table', 'clients')
            ->where('address_type', 'Primary');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'table_id')
            ->where('table', 'clients')
            ->where('is_deleted', 0);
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
}
