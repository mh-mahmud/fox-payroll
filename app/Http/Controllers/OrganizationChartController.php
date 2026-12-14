<?php

namespace App\Http\Controllers;

use App\Models\Employee;

class OrganizationChartController extends Controller
{
    public function index()
    {
        $employees = Employee::query()
            ->with(['branchRecord', 'departmentRecord', 'designationRecord', 'reportsTo'])
            ->orderBy('name')
            ->get();

        $departments = $employees
            ->groupBy(fn (Employee $employee) => $employee->department_id ?: 0)
            ->sortBy(fn ($members) => $members->first()->departmentRecord?->name ?? 'Unassigned Department')
            ->map(function ($members) {
                $memberIds = $members->pluck('id')->map(fn ($id) => (int) $id)->all();
                $employeesByManager = $members->groupBy(function (Employee $employee) use ($memberIds) {
                    $managerId = (int) ($employee->reports_to ?? 0);

                    return in_array($managerId, $memberIds, true) ? $managerId : 0;
                });
                $visited = [];

                $buildReports = function (int $managerId = 0) use (&$buildReports, &$visited, $employeesByManager) {
                    return $employeesByManager->get($managerId, collect())
                        ->map(function (Employee $employee) use (&$buildReports, &$visited) {
                            if (isset($visited[$employee->id])) {
                                return null;
                            }

                            $visited[$employee->id] = true;
                            $employee->setRelation('chartReports', $buildReports((int) $employee->id));

                            return $employee;
                        })
                        ->filter()
                        ->values();
                };

                $roots = $buildReports();
                foreach ($members as $employee) {
                    if (! isset($visited[$employee->id])) {
                        $visited[$employee->id] = true;
                        $employee->setRelation('chartReports', $buildReports((int) $employee->id));
                        $roots->push($employee);
                    }
                }

                return [
                    'name' => $members->first()->departmentRecord?->name ?? 'Unassigned Department',
                    'memberCount' => $members->count(),
                    'employees' => $roots,
                ];
            })
            ->values();

        $activeCount = $employees->where('employment_status', 'Active')->count();

        return view('organization_chart.index', [
            'departments' => $departments,
            'memberCount' => $employees->count(),
            'departmentCount' => $employees->pluck('department_id')->filter()->unique()->count(),
            'activeCount' => $activeCount,
            'inactiveCount' => $employees->where('employment_status', 'Inactive')->count(),
            'companyName' => config('app.name', 'Company'),
        ]);
    }
}
