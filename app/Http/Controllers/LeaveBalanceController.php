<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Department;
use App\Models\Designation;
use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;

class LeaveBalanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'employee_id' => 'nullable|integer|exists:employees,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'designation_id' => 'nullable|integer|exists:designations,id',
            'year' => 'nullable|integer|min:2000|max:2100',
        ]);
        $year = (int) ($validated['year'] ?? now()->year);

        $employeeQuery = Employee::query();
        if (! empty($validated['search'])) {
            $search = $validated['search'];
            $employeeQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('employee_code', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }
        if (! empty($validated['employee_id'])) {
            $employeeQuery->whereKey($validated['employee_id']);
        }
        if (! empty($validated['department_id'])) {
            $employeeQuery->where('department_id', $validated['department_id']);
        }
        if (! empty($validated['designation_id'])) {
            $employeeQuery->where('designation_id', $validated['designation_id']);
        }

        $employees = $employeeQuery->orderBy('name')->paginate(30)->withQueryString();
        $allEmployees = Employee::orderBy('name')->get();
        $departments = Department::where('status', 1)->orderBy('name')->get();
        $designations = Designation::where('status', 1)->orderBy('name')->get();
        $leaveTypes = LeaveType::where('status', 'Active')->orderBy('name')->get();

        $this->ensureBalancesExistForYear($year, $leaveTypes);

        $balances = LeaveBalance::whereIn('employee_id', $employees->pluck('id'))
            ->where('year', $year)
            ->with('leaveType')
            ->get()
            ->groupBy('employee_id');

        $lastSynced = LeaveBalance::where('year', $year)->max('updated_at');
        $years = range(now()->year - 1, now()->year + 1);

        return view('leave_balances.index', [
            'employees' => $employees,
            'allEmployees' => $allEmployees,
            'departments' => $departments,
            'designations' => $designations,
            'formattedBalances' => $balances,
            'leaveTypes' => $leaveTypes,
            'year' => $year,
            'years' => $years,
            'lastSynced' => $lastSynced,
        ]);
    }

    public function sync(Request $request)
    {
        $validated = $request->validate([
            'year' => 'required|integer|min:2000|max:2100',
        ]);
        $year = (int) $validated['year'];
        $leaveTypes = LeaveType::where('status', 'Active')->get();

        foreach (Employee::all() as $employee) {
            foreach ($leaveTypes as $leaveType) {
                $usedDays = LeaveApplication::where('employee_id', $employee->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('status', 'Approved')
                    ->whereYear('start_date', $year)
                    ->sum('days_count');
                $totalDays = $leaveType->max_days;

                LeaveBalance::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $leaveType->id,
                        'year' => $year,
                    ],
                    [
                        'total_days' => $totalDays,
                        'used_days' => $usedDays,
                        'available_days' => max(0, $totalDays - $usedDays),
                    ]
                );
            }
        }

        return redirect()->route('leave-balances', ['year' => $year])
            ->with('success', 'Leave balances synced successfully.');
    }

    private function ensureBalancesExistForYear(int $year, EloquentCollection $leaveTypes): void
    {
        if ($leaveTypes->isEmpty()) {
            return;
        }

        $leaveTypeIds = $leaveTypes->modelKeys();
        $approvedDays = LeaveApplication::query()
            ->selectRaw('employee_id, leave_type_id, SUM(days_count) as used_days')
            ->where('status', 'Approved')
            ->whereYear('start_date', $year)
            ->whereIn('leave_type_id', $leaveTypeIds)
            ->groupBy('employee_id', 'leave_type_id')
            ->get()
            ->mapWithKeys(fn ($row) => [
                $row->employee_id.'-'.$row->leave_type_id => (int) $row->used_days,
            ]);
        $now = now();

        Employee::query()
            ->select('id')
            ->chunkById(500, function ($employees) use ($year, $leaveTypes, $leaveTypeIds, $approvedDays, $now) {
                $employeeIds = $employees->modelKeys();
                $existingBalances = LeaveBalance::query()
                    ->where('year', $year)
                    ->whereIn('employee_id', $employeeIds)
                    ->whereIn('leave_type_id', $leaveTypeIds)
                    ->get(['employee_id', 'leave_type_id'])
                    ->mapWithKeys(fn (LeaveBalance $balance) => [
                        $balance->employee_id.'-'.$balance->leave_type_id => true,
                    ]);

                $rows = [];
                foreach ($employeeIds as $employeeId) {
                    foreach ($leaveTypes as $leaveType) {
                        $key = $employeeId.'-'.$leaveType->id;
                        if ($existingBalances->has($key)) {
                            continue;
                        }

                        $totalDays = $leaveType->max_days;
                        $usedDays = $approvedDays->get($key, 0);
                        $rows[] = [
                            'employee_id' => $employeeId,
                            'leave_type_id' => $leaveType->id,
                            'year' => $year,
                            'total_days' => $totalDays,
                            'used_days' => $usedDays,
                            'available_days' => max(0, $totalDays - $usedDays),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                foreach (array_chunk($rows, 100) as $chunk) {
                    // On a concurrent page load, don't overwrite an existing balance.
                    LeaveBalance::upsert($chunk, ['employee_id', 'leave_type_id', 'year'], ['employee_id']);
                }
            });
    }
}
