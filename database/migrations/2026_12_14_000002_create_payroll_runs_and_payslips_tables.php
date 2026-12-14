<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('frequency', 30);
            $table->date('period_start');
            $table->date('period_end');
            $table->date('pay_date');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('Draft');
            $table->unsignedInteger('employee_count')->default(0);
            $table->decimal('gross_pay', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('net_pay', 14, 2)->default(0);
            $table->timestamps();
            $table->index(['period_start', 'status']);
        });

        Schema::create('payroll_run_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('employee_name');
            $table->string('employee_code')->nullable();
            $table->decimal('base_salary', 14, 2)->default(0);
            $table->decimal('working_days', 8, 2)->default(0);
            $table->decimal('present_days', 8, 2)->default(0);
            $table->decimal('loss_of_pay_days', 8, 2)->default(0);
            $table->decimal('gross_pay', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('net_pay', 14, 2)->default(0);
            $table->json('details');
            $table->timestamps();
            $table->index(['payroll_run_id', 'employee_id']);
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_entry_id')->unique()->constrained('payroll_run_entries')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('status', 20)->default('Generated');
            $table->timestamp('generated_at');
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();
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
            'payslips.index' => 'Payslips',
            'payroll-runs.index' => 'Payroll Runs',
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
            'payslips.index',
            'payroll-runs.index',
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

        Schema::dropIfExists('payslips');
        Schema::dropIfExists('payroll_run_entries');
        Schema::dropIfExists('payroll_runs');
    }
};
