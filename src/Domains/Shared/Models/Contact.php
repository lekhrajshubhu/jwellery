<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Contact extends Authenticatable implements JWTSubject
{
    use HasFactory;

    protected $table = 'contacts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'profile_completed' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'is_worker' => 'boolean',
            'dob' => 'date',
            'ann_date' => 'date',
            'deleted_at' => 'datetime',
            'table_id' => 'integer',
            'profile_step' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo('user', 'table', 'table_id');
    }

    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }

}
