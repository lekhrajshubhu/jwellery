<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReminderDepartment extends Model
{
    use HasFactory;

    protected $table = 'reminder_departments';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_sms' => 'boolean',
            'is_email' => 'boolean',
            'is_flash' => 'boolean',
            'is_firebase' => 'boolean',
            'send_to_admin' => 'boolean',
            'send_to_vendor' => 'boolean',
            'send_to_provider' => 'boolean',
            'send_to_client' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'remind_after_days' => 'integer',
            'remind_before' => 'integer',
            'vendor_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function emailTemplate(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'email_template_id');
    }

    public function smsTemplate(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'sms_template_id');
    }

    public function flashTemplate(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'flash_template_id');
    }

    public function firebaseTemplate(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'firebase_template_id');
    }

}
