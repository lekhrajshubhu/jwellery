<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotificationDepartmentRule extends Model
{
    use HasFactory;

    protected $table = 'user_notification_department_rules';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_sms' => 'boolean',
            'is_email' => 'boolean',
            'is_flash' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'user_id' => 'integer',
            'client_id' => 'integer',
            'vendor_id' => 'integer',
            'service_provider_id' => 'integer',
            'table_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function userNotifDep(): BelongsTo
    {
        return $this->belongsTo(UserNotificationDepartment::class, 'user_notif_dep_id');
    }

    public function notifDep(): BelongsTo
    {
        return $this->belongsTo(NotificationDepartment::class, 'notif_dep_id');
    }

}
