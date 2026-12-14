<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class EmployeeSalaryViewTest extends TestCase
{
    public function test_employee_salary_loop_compiles_with_employee_scope(): void
    {
        $source = file_get_contents(resource_path('views/employee_salaries/index.blade.php'));
        $compiled = Blade::compileString($source);

        $this->assertStringNotContainsString('@forelse($employees as $employee)', $compiled);
        $this->assertStringContainsString('foreach($__currentLoopData as $employee)', $compiled);
    }
}
