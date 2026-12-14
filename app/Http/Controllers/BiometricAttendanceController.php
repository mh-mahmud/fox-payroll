<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BiometricAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50'],
        ]);

        $selectedDate = Carbon::createFromFormat('Y-m-d', $filters['date'] ?? today()->toDateString())->startOfDay();
        $perPage = (int) ($filters['per_page'] ?? 10);
        $recordsQuery = AttendanceRecord::query()
            ->with(['employee.designationRecord', 'device'])
            ->whereDate('attendance_date', $selectedDate->toDateString())
            ->whereNotNull('attendance_device_id')
            ->whereNotNull('check_in_at')
            ->orderBy('employee_id');

        if (! empty($filters['employee_id'])) {
            $recordsQuery->where('employee_id', $filters['employee_id']);
        }

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $recordsQuery->whereHas('employee', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        $records = $recordsQuery->paginate($perPage)->withQueryString();
        $weekStart = $selectedDate->copy()->startOfWeek(Carbon::MONDAY);
        $weekDays = collect(range(0, 6))
            ->map(fn (int $offset) => $weekStart->copy()->addDays($offset));

        return view('biometric_attendance.index', [
            'records' => $records,
            'employeeOptions' => Employee::query()->orderBy('name')->get(['id', 'name', 'employee_code']),
            'selectedDate' => $selectedDate,
            'weekDays' => $weekDays,
            'perPage' => $perPage,
            'monthLabel' => $selectedDate->format('F Y'),
            'hasDemoData' => $records->getCollection()->contains(
                fn (AttendanceRecord $record) => $record->source === 'seeded_demo'
            ),
        ]);
    }
}
