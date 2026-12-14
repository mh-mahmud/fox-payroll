<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttendanceDevice extends Model
{
    public const DEVICE_TYPES = [
        'fingerprint' => 'Fingerprint',
        'rfid_card' => 'RFID Card',
        'face_recognition' => 'Face Recognition',
        'mixed' => 'Mixed',
    ];

    public const CONNECTION_METHODS = [
        'cloud_push' => 'Cloud push (device -> server)',
        'lan_agent' => 'LAN agent (local PC polls it)',
    ];

    public const AGENT_DRIVERS = [
        'zkteco_tcp' => 'ZKTeco (TCP / port 4370)',
        'zk_access_db' => 'Database Source (ZKAccess)',
        'zkteco_pull_sdk' => 'ZKTeco (Pull SDK)',
        'suprema' => 'Suprema',
        'hikvision' => 'Hikvision',
        'generic' => 'Generic / Other',
    ];

    protected $fillable = [
        'branch_id',
        'name',
        'device_uid',
        'device_type',
        'connection_method',
        'agent_driver',
        'ip_address',
        'port',
        'is_enabled',
        'sync_authorized',
        'last_seen_at',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'sync_authorized' => 'boolean',
        'last_seen_at' => 'datetime',
        'port' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(DeviceSyncLog::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function latestSyncLog(): HasOne
    {
        return $this->hasOne(DeviceSyncLog::class, 'attendance_device_id')
            ->latestOfMany('occurred_at');
    }

    public function getDeviceTypeLabelAttribute(): string
    {
        return self::DEVICE_TYPES[$this->device_type] ?? $this->device_type;
    }

    public function getConnectionMethodLabelAttribute(): string
    {
        return self::CONNECTION_METHODS[$this->connection_method] ?? $this->connection_method;
    }

    public function getAgentDriverLabelAttribute(): ?string
    {
        return $this->agent_driver
            ? (self::AGENT_DRIVERS[$this->agent_driver] ?? $this->agent_driver)
            : null;
    }
}
