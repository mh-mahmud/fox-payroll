<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = [
        'name',
        'description',
        'start_time',
        'end_time',
        'break_duration',
        'break_start_time',
        'break_end_time',
        'grace_period',
        'is_night_shift',
        'status',
    ];

    protected $casts = [
        'break_duration' => 'integer',
        'grace_period' => 'integer',
        'is_night_shift' => 'boolean',
    ];

    protected $appends = ['type', 'working_hours'];

    public function getTypeAttribute(): string
    {
        return $this->is_night_shift ? 'Night Shift' : 'Day Shift';
    }

    public function getWorkingHoursAttribute(): float
    {
        if (! $this->start_time || ! $this->end_time) {
            return 0.0;
        }

        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        $minutes = max(0, $start->diffInMinutes($end) - (int) $this->break_duration);

        return round($minutes / 60, 1);
    }
}