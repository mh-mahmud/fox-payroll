<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceSyncLog extends Model
{
    protected $fillable = [
        'attendance_device_id',
        'event_type',
        'status',
        'message',
        'records_received',
        'occurred_at',
    ];

    protected $casts = [
        'records_received' => 'integer',
        'occurred_at' => 'datetime',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
    }
}
