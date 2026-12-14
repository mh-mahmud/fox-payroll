<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        $branchIds = Branch::pluck('id')->toArray();
        $departmentIds = Department::pluck('id')->toArray();
        $designationIds = Designation::pluck('id')->toArray();
        $managerByDepartment = [];

        for ($i = 0; $i < 200; $i++) {
            $departmentId = empty($departmentIds) ? null : $departmentIds[array_rand($departmentIds)];
            $departmentKey = $departmentId ?? 'unassigned';
            $employee = Employee::factory()->create([
                'branch_id' => empty($branchIds) ? null : $branchIds[array_rand($branchIds)],
                'department_id' => $departmentId,
                'designation_id' => empty($designationIds) ? null : $designationIds[array_rand($designationIds)],
                'reports_to' => $managerByDepartment[$departmentKey] ?? null,
            ]);

            $managerByDepartment[$departmentKey] ??= $employee->id;
        }
    }
}
