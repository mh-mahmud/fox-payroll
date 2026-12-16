<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeeController;
use App\Models\Employee;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

class EmployeeShiftAssignmentTest extends TestCase
{
    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = config('database.default');
        config([
            'database.default' => 'employee_shift_test',
            'database.connections.employee_shift_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('employee_shift_test');

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status');
        });
        foreach (['branches', 'departments', 'designations', 'attendance_policies', 'document_types'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('branch_name')->nullable();
                $table->string('status')->nullable();
            });
        }
        Schema::create('weekend_setups', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->boolean('status')->default(true);
        });
        Schema::create('employee_custom_attributes', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('label')->nullable();
            $table->text('options')->nullable();
            $table->string('type')->nullable();
            $table->boolean('is_required')->default(false);
        });

        DB::table('shifts')->insert([
            ['id' => 1, 'name' => 'Day Shift', 'status' => 'active'],
            ['id' => 2, 'name' => 'Retired Shift', 'status' => 'inactive'],
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('employee_shift_test');
        config(['database.default' => $this->originalConnection]);

        parent::tearDown();
    }

    public function test_active_shift_is_listed_and_accepted_for_new_employees(): void
    {
        $controller = app(EmployeeController::class);
        $lookups = $this->invokePrivate($controller, 'lookups');
        $this->assertSame([1], $lookups['shifts']->pluck('id')->all());

        $validated = $this->invokePrivate($controller, 'validated', [
            Request::create('/employees', 'POST', $this->employeeInput(1)),
        ]);
        $this->assertSame(1, $validated['shift_id']);
    }

    public function test_inactive_shift_cannot_be_assigned_to_a_new_employee(): void
    {
        $this->expectException(ValidationException::class);

        $this->invokePrivate(app(EmployeeController::class), 'validated', [
            Request::create('/employees', 'POST', $this->employeeInput(2)),
        ]);
    }

    public function test_existing_inactive_shift_is_available_when_editing_employee(): void
    {
        $employee = new Employee(['shift_id' => 2]);
        $controller = app(EmployeeController::class);

        $lookups = $this->invokePrivate($controller, 'lookups', [$employee]);
        $this->assertSame([1, 2], $lookups['shifts']->pluck('id')->all());

        $validated = $this->invokePrivate($controller, 'validated', [
            Request::create('/employees', 'PUT', $this->employeeInput(2)),
            $employee,
        ]);
        $this->assertSame(2, $validated['shift_id']);
    }

    private function employeeInput(int $shiftId): array
    {
        return [
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'phone' => '2025550123',
            'date_of_birth' => '1990-01-01',
            'gender' => 'Male',
            'shift_id' => $shiftId,
        ];
    }

    private function invokePrivate(object $controller, string $method, array $arguments = []): mixed
    {
        $reflection = new ReflectionMethod($controller, $method);

        return $reflection->invokeArgs($controller, $arguments);
    }
}
