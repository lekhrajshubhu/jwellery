<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Systha\Jwellery\Domains\Shared\Models\Address;

class Vendor extends Model
{
    use HasFactory;

    protected $table = 'vendors';

    protected $guarded = [];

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
        return $this->belongsTo(\Systha\Jwellery\Domains\Auth\Models\Client::class, 'client_id');
    }

    public function address(): HasOne
    {
        return $this->hasOne(Address::class, 'table_id')
            ->where('table', 'vendors')
            ->where('address_type', 'Primary');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'table_id')
            ->where('table', 'vendors')
            ->where('is_deleted', 0);
    }

}
