<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->string('type', 20);
            $table->string('calculation_type', 20);
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('status', 20)->default('Active');
            $table->timestamps();
        });

        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained('employees')->cascadeOnDelete();
            $table->string('status', 20)->default('Active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_salary_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_salary_id')->constrained('employee_salaries')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained('salary_components')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['employee_salary_id', 'salary_component_id'], 'employee_salary_component_unique');
        });

        $payrollMenuId = DB::table('menus')
            ->whereNull('parent_id')
            ->where('name', 'Payroll Management')
            ->value('id');

        if (! $payrollMenuId) {
            $payrollMenuId = DB::table('menus')->insertGetId([
                'parent_id' => null,
                'name' => 'Payroll Management',
                'sub_name' => 'payroll-management',
                'show_in_menu' => 1,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            'salary-components.index' => 'Salary Components',
            'employee-salaries.index' => 'Employee Salaries',
        ] as $routeName => $label) {
            DB::table('menus')->updateOrInsert(
                ['sub_name' => $routeName],
                [
                    'parent_id' => $payrollMenuId,
                    'name' => $label,
                    'show_in_menu' => 1,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('menus')->whereIn('sub_name', [
            'salary-components.index',
            'employee-salaries.index',
        ])->delete();

        DB::table('menus')
            ->whereNull('parent_id')
            ->where('sub_name', 'payroll-management')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('menus as child_menus')
                    ->whereColumn('child_menus.parent_id', 'menus.id');
            })
            ->delete();

        Schema::dropIfExists('employee_salary_components');
        Schema::dropIfExists('employee_salaries');
        Schema::dropIfExists('salary_components');
    }
};
