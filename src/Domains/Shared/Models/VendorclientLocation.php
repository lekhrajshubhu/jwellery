<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VendorclientLocation extends Model
{
    use HasFactory;

    protected $table = 'vendorclient_locations';

    protected $guarded = [];
    protected $with = ['company', 'profileImage'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'vendor_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
            'commission' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function profileImage(): HasOne
    {
        return $this->hasOne(EcommFile::class, 'table_id', 'id')
            ->where('type', 'attachmnt')
            ->where('table_name', 'vendorclient_locations')
            ->where('is_deleted', 0);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(VendorWorkingHour::class, 'location_id')
            ->where('is_deleted', 0);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'location_id')->where('is_deleted', 0);
    }

}
