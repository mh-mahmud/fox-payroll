<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\AttendanceRegularizationRequest;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceRegularizationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])],
            'q' => ['nullable', 'string', 'max:100'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'in:9,18,27'],
        ]);

        if (! empty($filters['from_date']) && ! empty($filters['to_date']) && $filters['to_date'] < $filters['from_date']) {
            throw ValidationException::withMessages([
                'to_date' => 'The end date must be on or after the start date.',
            ]);
        }

        $counts = AttendanceRegularizationRequest::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $counts = collect(AttendanceRegularizationRequest::STATUSES)
            ->mapWithKeys(fn (string $label, string $status) => [$status => (int) $counts->get($status, 0)]);
        $totalRequests = $counts->sum();

        $query = AttendanceRegularizationRequest::query()
            ->with(['employee.designationRecord', 'attendanceRecord'])
            ->latest('created_at');

        $status = $filters['status'] ?? 'all';
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->whereHas('employee', function ($employeeQuery) use ($search) {
                $employeeQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['from_date']) || ! empty($filters['to_date'])) {
            $query->whereHas('attendanceRecord', function ($recordQuery) use ($filters) {
                $recordQuery
                    ->when($filters['from_date'] ?? null, fn ($builder, $date) => $builder->whereDate('attendance_date', '>=', $date))
                    ->when($filters['to_date'] ?? null, fn ($builder, $date) => $builder->whereDate('attendance_date', '<=', $date));
            });
        }

        $requests = $query->paginate((int) ($filters['per_page'] ?? 9))->withQueryString();
        $approvedCount = $counts->get('approved', 0);

        return view('attendance_regularizations.index', [
            'requests' => $requests,
            'employeeOptions' => Employee::query()->orderBy('name')->get(['id', 'name', 'employee_code']),
            'counts' => $counts,
            'totalRequests' => $totalRequests,
            'approvedRate' => $totalRequests > 0 ? round(($approvedCount / $totalRequests) * 100, 1) : 0,
            'activeStatus' => $status,
            'perPage' => (int) ($filters['per_page'] ?? 9),
        ]);
    }

    public function attendanceRecords(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
        ]);

        return response()->json(
            AttendanceRecord::query()
                ->where('employee_id', $validated['employee_id'])
                ->latest('attendance_date')
                ->get(['id', 'attendance_date', 'check_in_at', 'check_out_at', 'status'])
                ->map(fn (AttendanceRecord $record) => [
                    'id' => $record->id,
                    'date' => $record->attendance_date->toDateString(),
                    'check_in' => $record->check_in_at ? substr($record->check_in_at, 0, 5) : null,
                    'check_out' => $record->check_out_at ? substr($record->check_out_at, 0, 5) : null,
                ])
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_record_id' => [
                'required',
                'integer',
                Rule::exists('attendance_records', 'id')
                    ->where(fn ($query) => $query->where('employee_id', $request->input('employee_id'))),
                Rule::unique('attendance_regularization_requests', 'attendance_record_id')
                    ->where(fn ($query) => $query->where('status', 'pending')),
            ],
            'requested_check_in_at' => ['required', 'date_format:H:i'],
            'requested_check_out_at' => ['required', 'date_format:H:i', 'after:requested_check_in_at'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($validated) {
            $record = AttendanceRecord::query()
                ->whereKey($validated['attendance_record_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (AttendanceRegularizationRequest::query()
                ->where('attendance_record_id', $record->id)
                ->where('status', 'pending')
                ->exists()) {
                throw ValidationException::withMessages([
                    'attendance_record_id' => 'A pending request already exists for this attendance record.',
                ]);
            }

            AttendanceRegularizationRequest::query()->create([
                'employee_id' => $validated['employee_id'],
                'attendance_record_id' => $record->id,
                'original_check_in_at' => $record->check_in_at,
                'original_check_out_at' => $record->check_out_at,
                'requested_check_in_at' => $validated['requested_check_in_at'],
                'requested_check_out_at' => $validated['requested_check_out_at'],
                'reason' => $validated['reason'],
                'status' => 'pending',
            ]);
        });

        return $this->indexRedirect($request, true)->with('success', 'Attendance regularization request submitted.');
    }

    public function approve(Request $request, AttendanceRegularizationRequest $attendanceRegularization)
    {
        DB::transaction(function () use ($attendanceRegularization) {
            $regularization = AttendanceRegularizationRequest::query()
                ->whereKey($attendanceRegularization->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensurePending($regularization);

            $record = AttendanceRecord::query()
                ->whereKey($regularization->attendance_record_id)
                ->lockForUpdate()
                ->firstOrFail();
            $checkIn = Carbon::parse($regularization->requested_check_in_at);
            $checkOut = Carbon::parse($regularization->requested_check_out_at);
            $shiftEnd = Carbon::parse('17:00');

            $record->update([
                'status' => 'present',
                'check_in_at' => $regularization->requested_check_in_at,
                'check_out_at' => $regularization->requested_check_out_at,
                'is_late' => $checkIn->format('H:i:s') > '09:00:00',
                'is_early_departure' => $checkOut->format('H:i:s') < '17:00:00',
                'overtime_minutes' => $checkOut->gt($shiftEnd) ? $shiftEnd->diffInMinutes($checkOut) : 0,
                'source' => 'regularization',
            ]);

            $regularization->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        return $this->indexRedirect($request)->with('success', 'Attendance request approved.');
    }

    public function reject(Request $request, AttendanceRegularizationRequest $attendanceRegularization)
    {
        DB::transaction(function () use ($attendanceRegularization) {
            $regularization = AttendanceRegularizationRequest::query()
                ->whereKey($attendanceRegularization->id)
                ->lockForUpdate()
                ->firstOrFail();
            $this->ensurePending($regularization);
            $regularization->update([
                'status' => 'rejected',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        return $this->indexRedirect($request)->with('success', 'Attendance request rejected.');
    }

    private function ensurePending(AttendanceRegularizationRequest $regularization): void
    {
        if ($regularization->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Only pending requests can be reviewed.',
            ]);
        }
    }

    private function indexRedirect(Request $request, bool $useReturnFilters = false)
    {
        $filterKeys = ['status', 'q', 'employee_id', 'from_date', 'to_date', 'per_page'];
        $filters = [];
        foreach ($filterKeys as $key) {
            $value = $request->input($useReturnFilters ? 'return_'.$key : $key);
            if ($value !== null && $value !== '') {
                $filters[$key] = $value;
            }
        }

        return redirect()->route('attendance-regularizations.index', $filters);
    }
}
