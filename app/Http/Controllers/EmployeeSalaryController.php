<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\SalaryComponent;
use App\Services\PayrollCalculationService;
use App\Services\PayrollPeriodCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeSalaryController extends Controller
{
    public function index(Request $request, PayrollCalculationService $calculations)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'status' => ['nullable', Rule::in(['Active', 'Inactive'])],
        ]);

        $query = Employee::query()->with(['salaryProfile.components']);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (($filters['status'] ?? null) === 'Active') {
            $query->whereDoesntHave('salaryProfile', fn ($query) => $query->where('status', 'Inactive'));
        } elseif (($filters['status'] ?? null) === 'Inactive') {
            $query->whereHas('salaryProfile', fn ($query) => $query->where('status', 'Inactive'));
        }

        $employees = $query->orderBy('name')->paginate(10)->withQueryString();
        $employees->getCollection()->each(function (Employee $employee) use ($calculations) {
            $components = $employee->salaryProfile?->components ?? collect();
            $employee->setAttribute(
                'salary_component_totals',
                $calculations->calculate((float) ($employee->base_salary ?? 0), $components)
            );
        });

        $counts = [
            'All' => Employee::count(),
            'Active' => Employee::whereDoesntHave('salaryProfile', fn ($query) => $query->where('status', 'Inactive'))->count(),
            'Inactive' => Employee::whereHas('salaryProfile', fn ($query) => $query->where('status', 'Inactive'))->count(),
        ];

        return view('employee_salaries.index', [
            'employees' => $employees,
            'components' => SalaryComponent::where('status', 'Active')->orderBy('name')->get(),
            'counts' => $counts,
            'statusFilter' => $filters['status'] ?? 'All',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'component_ids' => ['nullable', 'array'],
            'component_ids.*' => ['integer', 'distinct', 'exists:salary_components,id'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $componentIds = $validated['component_ids'] ?? [];
        if ($componentIds && SalaryComponent::whereIn('id', $componentIds)->where('status', '!=', 'Active')->exists()) {
            return back()->withErrors([
                'component_ids' => 'Only active salary components can be assigned.',
            ])->withInput();
        }

        DB::transaction(function () use ($validated, $componentIds) {
            $salary = EmployeeSalary::updateOrCreate(
                ['employee_id' => $validated['employee_id']],
                [
                    'status' => $validated['status'],
                    'notes' => $validated['notes'] ?? null,
                ]
            );
            $salary->components()->sync($componentIds);
        });

        return redirect()->route('employee-salaries.index')
            ->with('success', 'Employee salary settings saved successfully.');
    }

    public function toggleStatus(Employee $employee)
    {
        $salary = $employee->salaryProfile()->firstOrCreate([], ['status' => 'Active']);
        $salary->update([
            'status' => $salary->status === 'Active' ? 'Inactive' : 'Active',
        ]);

        return back()->with('success', 'Employee salary status updated.');
    }

    public function destroy(Employee $employee)
    {
        $employee->salaryProfile()->delete();

        return back()->with('success', 'Employee salary components removed.');
    }

    public function calculation(Request $request, Employee $employee, PayrollPeriodCalculator $periodCalculator)
    {
        $filters = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->endOfDay();
        $period = $periodCalculator->calculate($employee, $monthStart, $monthEnd);

        return view('employee_salaries.calculation', [
            'employee' => $employee,
            'profile' => $period['profile'],
            'month' => $month,
            'year' => $year,
            'monthStart' => $monthStart,
            'monthLabel' => $monthStart->format('F Y'),
            'summary' => $period['summary'],
            'payroll' => $period['payroll'],
            'dailyAttendance' => $period['daily_attendance'],
            'years' => collect(range(now()->year - 2, now()->year + 1)),
        ]);
    }
}
