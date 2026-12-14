<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class AttendanceRecord extends Model
{
    public const STATUSES = [
        'present' => 'Present',
        'absent' => 'Absent',
        'half_day' => 'Half Day',
        'on_leave' => 'On Leave',
        'holiday' => 'Holiday',
        'day_off' => 'Day Off',
        'future' => 'Future',
        'not_added' => 'Attendance Not Added',
    ];

    protected $fillable = [
        'employee_id',
        'attendance_device_id',
        'attendance_date',
        'status',
        'check_in_at',
        'check_out_at',
        'is_late',
        'is_early_departure',
        'overtime_minutes',
        'source',
        'notes',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'is_late' => 'boolean',
        'is_early_departure' => 'boolean',
        'overtime_minutes' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
    }

    public function getTotalHoursAttribute(): ?string
    {
        if (! $this->check_in_at || ! $this->check_out_at) {
            return null;
        }

        $minutes = Carbon::parse($this->check_in_at)
            ->diffInMinutes(Carbon::parse($this->check_out_at));

        return number_format($minutes / 60, 2).'h';
    }
}
