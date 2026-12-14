<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceRecordController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50'],
        ]);

        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);
        $perPage = (int) ($filters['per_page'] ?? 10);
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->endOfDay();
        $monthDays = collect(range(0, $monthStart->daysInMonth - 1))
            ->map(fn (int $offset) => $monthStart->copy()->addDays($offset));

        $employeeQuery = Employee::query()
            ->with(['departmentRecord', 'designationRecord'])
            ->orderBy('name');
        if (! empty($filters['employee_id'])) {
            $employeeQuery->whereKey($filters['employee_id']);
        }

        $employees = $employeeQuery->paginate($perPage)->withQueryString();
        $records = AttendanceRecord::query()
            ->with('device')
            ->whereIn('employee_id', $employees->getCollection()->modelKeys())
            ->whereBetween('attendance_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->keyBy(fn (AttendanceRecord $record) => $record->employee_id.':'.$record->attendance_date->toDateString());

        $workingDays = $monthDays->filter(
            fn (Carbon $date) => ! $date->isWeekend()
        )->count();

        $employees->setCollection($employees->getCollection()->map(function (Employee $employee) use ($monthDays, $records, $workingDays) {
            $grid = $monthDays->mapWithKeys(function (Carbon $date) use ($employee, $records) {
                $record = $records->get($employee->id.':'.$date->toDateString());
                $fallbackStatus = $date->isWeekend()
                    ? 'day_off'
                    : ($date->gt(today()) ? 'future' : 'not_added');

                return [$date->day => [
                    'date' => $date,
                    'record' => $record,
                    'status' => $record?->status ?? $fallbackStatus,
                ]];
            });

            $attendanceTotal = $grid->sum(fn (array $day) => match ($day['status']) {
                'present' => 1,
                'half_day' => 0.5,
                default => 0,
            });

            $employee->setAttribute('attendance_grid', $grid);
            $employee->setAttribute(
                'attendance_total',
                $workingDays > 0 ? number_format($attendanceTotal, 1).'/'.$workingDays : '-'
            );

            return $employee;
        }));

        $currentYear = now()->year;
        $years = collect(range($currentYear - 2, $currentYear + 1));
        if (! $years->contains($year)) {
            $years->push($year);
            $years = $years->sort()->values();
        }

        return view('attendance_records.index', [
            'employees' => $employees,
            'employeeOptions' => Employee::query()->orderBy('name')->get(['id', 'name', 'employee_code']),
            'monthDays' => $monthDays,
            'month' => $month,
            'year' => $year,
            'perPage' => $perPage,
            'years' => $years,
            'monthName' => $monthStart->format('F'),
            'monthLabel' => $monthStart->format('F Y'),
            'statuses' => AttendanceRecord::STATUSES,
            'hasDemoData' => $records->contains(fn (AttendanceRecord $record) => $record->source === 'seeded_demo'),
            'defaultDate' => $month === now()->month && $year === now()->year
                ? today()->toDateString()
                : $monthStart->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRecord($request);
        AttendanceRecord::create($this->recordAttributes($validated));

        return $this->indexRedirect($request)->with('success', 'Attendance record added.');
    }

    public function update(Request $request, AttendanceRecord $attendanceRecord)
    {
        $validated = $this->validateRecord($request, $attendanceRecord);
        $attendanceRecord->update($this->recordAttributes($validated, $attendanceRecord));

        return $this->indexRedirect($request)->with('success', 'Attendance record updated.');
    }

    private function validateRecord(Request $request, ?AttendanceRecord $attendanceRecord = null): array
    {
        $status = $request->input('status', 'present');
        $requiresClockTimes = in_array($status, ['present', 'half_day'], true);
        $clockInRules = [$requiresClockTimes ? 'required' : 'nullable', 'date_format:H:i'];
        $clockOutRules = [$requiresClockTimes ? 'required' : 'nullable', 'date_format:H:i'];
        if ($requiresClockTimes) {
            $clockOutRules[] = 'after:check_in_at';
        } elseif ($request->filled('check_in_at') || $request->filled('check_out_at')) {
            $clockInRules[] = 'required_with:check_out_at';
            $clockOutRules[] = 'required_with:check_in_at';
            $clockOutRules[] = 'after:check_in_at';
        }

        return $request->validate([
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
                Rule::unique('attendance_records', 'employee_id')
                    ->where(fn ($query) => $query->where('attendance_date', $request->input('attendance_date')))
                    ->ignore($attendanceRecord?->id),
            ],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'check_in_at' => $clockInRules,
            'check_out_at' => $clockOutRules,
            'status' => ['required', Rule::in(array_keys(AttendanceRecord::STATUSES))],
            'is_late' => ['nullable', 'boolean'],
            'is_early_departure' => ['nullable', 'boolean'],
            'has_overtime' => ['nullable', 'boolean'],
            'overtime_minutes' => [
                $request->boolean('has_overtime') ? 'required' : 'nullable',
                'integer',
                $request->boolean('has_overtime') ? 'min:1' : 'min:0',
                'max:65535',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'return_employee_id' => ['nullable', 'integer'],
            'return_month' => ['nullable', 'integer', 'between:1,12'],
            'return_year' => ['nullable', 'integer', 'between:2000,2100'],
            'return_per_page' => ['nullable', 'integer', 'in:10,25,50'],
            'record_id' => ['nullable', 'integer'],
        ]);
    }

    private function recordAttributes(array $validated, ?AttendanceRecord $attendanceRecord = null): array
    {
        $checkIn = $validated['check_in_at'] ?? null;
        $checkOut = $validated['check_out_at'] ?? null;
        $status = $validated['status'];
        $overtimeMinutes = ! empty($validated['has_overtime'])
            ? (int) $validated['overtime_minutes']
            : 0;

        return [
            'employee_id' => $validated['employee_id'],
            'attendance_device_id' => $attendanceRecord?->attendance_device_id,
            'attendance_date' => $validated['attendance_date'],
            'status' => $status,
            'check_in_at' => $checkIn,
            'check_out_at' => $checkOut,
            'is_late' => ! empty($validated['is_late']),
            'is_early_departure' => ! empty($validated['is_early_departure']),
            'overtime_minutes' => $overtimeMinutes,
            'source' => 'manual',
            'notes' => $validated['notes'] ?? null,
        ];
    }

    private function indexRedirect(Request $request)
    {
        $filters = array_filter([
            'employee_id' => $request->input('return_employee_id'),
            'month' => $request->input('return_month'),
            'year' => $request->input('return_year'),
            'per_page' => $request->input('return_per_page'),
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()->route('attendance-records.index', $filters);
    }
}
