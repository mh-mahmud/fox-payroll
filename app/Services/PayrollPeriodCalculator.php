<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveApplication;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class PayrollPeriodCalculator
{
    public function __construct(private PayrollCalculationService $calculations) {}

    public function calculate(Employee $employee, Carbon $start, Carbon $end): array
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->endOfDay();
        $profile = $employee->salaryProfile()->with('components')->first();
        $records = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn (AttendanceRecord $record) => $record->attendance_date->toDateString());
        $leaveApplications = LeaveApplication::query()
            ->with('leaveType')
            ->where('employee_id', $employee->id)
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get();

        $leaveByDate = [];
        foreach ($leaveApplications as $application) {
            $leaveStart = $application->start_date->greaterThan($start) ? $application->start_date->copy() : $start->copy();
            $leaveEnd = $application->end_date->lessThan($end) ? $application->end_date->copy() : $end->copy();

            foreach (CarbonPeriod::create($leaveStart, $leaveEnd) as $date) {
                if (! $date->isWeekend()) {
                    $leaveByDate[$date->toDateString()] = (bool) $application->leaveType?->is_paid;
                }
            }
        }

        $dailyAttendance = collect();
        $summary = [
            'working_days' => 0,
            'present' => 0,
            'half_days' => 0,
            'holidays' => 0,
            'paid_leave' => 0,
            'unpaid_leave' => 0,
            'absent' => 0,
            'overtime_minutes' => 0,
        ];

        foreach (CarbonPeriod::create($start, $end) as $date) {
            $dateKey = $date->toDateString();
            $record = $records->get($dateKey);
            $status = $record?->status ?? ($date->isWeekend()
                ? 'day_off'
                : ($date->isFuture() ? 'future' : 'not_added'));
            $isWorkday = ! $date->isWeekend();

            if ($isWorkday) {
                $summary['working_days']++;
            }

            if (isset($leaveByDate[$dateKey]) && $isWorkday && ! in_array($status, ['present', 'half_day', 'holiday', 'day_off'], true)) {
                $leaveByDate[$dateKey] ? $summary['paid_leave']++ : $summary['unpaid_leave']++;
                $status = 'on_leave';
            } elseif ($status === 'on_leave' && $isWorkday) {
                $summary['paid_leave']++;
            } elseif ($isWorkday) {
                match ($status) {
                    'present' => $summary['present']++,
                    'half_day' => $summary['half_days']++,
                    'holiday' => $summary['holidays']++,
                    'absent' => $summary['absent']++,
                    default => null,
                };
            }

            if ($record) {
                $summary['overtime_minutes'] += $record->overtime_minutes;
            }
            if ($isWorkday && in_array($status, ['holiday', 'day_off'], true)) {
                $summary['working_days']--;
            }

            $dailyAttendance->push([
                'date' => $date->copy(),
                'record' => $record,
                'status' => $status,
                'status_label' => AttendanceRecord::STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status)),
            ]);
        }

        $lossOfPayDays = $summary['absent'] + ($summary['half_days'] * 0.5) + $summary['unpaid_leave'];
        $overtimeHours = $summary['overtime_minutes'] / 60;
        $payroll = $this->calculations->calculate(
            (float) ($employee->base_salary ?? 0),
            $profile?->components ?? collect(),
            (float) $summary['working_days'],
            (float) $lossOfPayDays,
            $overtimeHours
        );

        return [
            'profile' => $profile,
            'summary' => $summary,
            'payroll' => $payroll,
            'daily_attendance' => $dailyAttendance,
        ];
    }
}
