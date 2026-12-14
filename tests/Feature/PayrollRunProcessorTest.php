<?php

namespace Tests\Feature;

use App\Http\Controllers\PayrollRunController;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\SalaryComponent;
use App\Services\PayrollRunProcessor;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PayrollRunProcessorTest extends TestCase
{
    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = config('database.default');
        config([
            'database.default' => 'payroll_test',
            'database.connections.payroll_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('payroll_test');

        $schema = Schema::connection('payroll_test');
        $schema->create('menus', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name');
            $table->string('sub_name')->nullable();
            $table->boolean('show_in_menu')->default(true);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
        $schema->create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('employee_code')->nullable();
            $table->decimal('base_salary', 14, 2)->nullable();
            $table->string('employment_status')->nullable();
            $table->timestamps();
        });
        $schema->create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type', 20);
            $table->string('calculation_type', 20);
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('status', 20)->default('Active');
            $table->timestamps();
        });
        $schema->create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->string('status', 20)->default('Active');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        $schema->create('employee_salary_components', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_salary_id');
            $table->unsignedBigInteger('salary_component_id');
            $table->timestamps();
        });
        $schema->create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->date('attendance_date');
            $table->string('status');
            $table->integer('overtime_minutes')->default(0);
            $table->time('check_in_at')->nullable();
            $table->time('check_out_at')->nullable();
            $table->boolean('is_late')->default(false);
            $table->boolean('is_early_departure')->default(false);
            $table->timestamps();
        });
        $schema->create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_paid')->default(true);
            $table->timestamps();
        });
        $schema->create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id')->nullable();
            $table->string('status');
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_12_14_000002_create_payroll_runs_and_payslips_tables.php');
        $migration->up();

        $this->assertDatabaseHas('menus', ['sub_name' => 'payslips.index', 'name' => 'Payslips'], 'payroll_test');
        $this->assertDatabaseHas('menus', ['sub_name' => 'payroll-runs.index', 'name' => 'Payroll Runs'], 'payroll_test');
    }

    protected function tearDown(): void
    {
        DB::purge('payroll_test');
        config(['database.default' => $this->originalConnection]);

        parent::tearDown();
    }

    public function test_it_processes_a_run_and_generates_its_payslip_from_saved_payroll_values(): void
    {
        $employee = Employee::create([
            'name' => 'Test Employee',
            'employee_code' => 'EMP-TEST',
            'base_salary' => 1000,
            'employment_status' => 'Active',
        ]);
        Employee::create([
            'name' => 'Inactive Employee',
            'employee_code' => 'EMP-INACTIVE',
            'base_salary' => 500,
            'employment_status' => 'Inactive',
        ]);
        $profile = $employee->salaryProfile()->create(['status' => 'Active']);
        $earning = SalaryComponent::create([
            'name' => 'Allowance',
            'type' => 'earning',
            'calculation_type' => 'fixed',
            'amount' => 100,
            'status' => 'Active',
        ]);
        $deduction = SalaryComponent::create([
            'name' => 'Contribution',
            'type' => 'deduction',
            'calculation_type' => 'fixed',
            'amount' => 50,
            'status' => 'Active',
        ]);
        $profile->components()->attach([$earning->id, $deduction->id]);

        DB::table('attendance_records')->insert([
            ['employee_id' => $employee->id, 'attendance_date' => '2026-12-01', 'status' => 'present', 'overtime_minutes' => 0],
            ['employee_id' => $employee->id, 'attendance_date' => '2026-12-02', 'status' => 'absent', 'overtime_minutes' => 0],
        ]);
        $run = PayrollRun::create([
            'title' => 'December 2026 Payroll',
            'frequency' => 'Custom',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-02',
            'pay_date' => '2027-01-05',
            'status' => 'Draft',
        ]);

        $processed = app(PayrollRunProcessor::class)->process($run);

        $this->assertSame('Completed', $processed->status);
        $this->assertSame(1, $processed->employee_count);
        $this->assertSame('600.00', $processed->gross_pay);
        $this->assertSame('50.00', $processed->total_deductions);
        $this->assertSame('550.00', $processed->net_pay);
        $this->assertDatabaseCount('payroll_run_entries', 1, 'payroll_test');
        $this->assertSame(1, $processed->entries()->first()->details['attendance']['effective_paid_days']);

        $this->assertSame(1, app(PayrollRunProcessor::class)->generatePayslips($processed));
        $this->assertSame(0, app(PayrollRunProcessor::class)->generatePayslips($processed));
        $this->assertDatabaseHas('payslips', [
            'payroll_run_entry_id' => $processed->entries()->value('id'),
            'employee_id' => $employee->id,
            'status' => 'Generated',
        ], 'payroll_test');

        $payslip = Payslip::with('runEntry.run')->firstOrFail();
        $pdfContents = Pdf::loadView('payslips.pdf', ['payslip' => $payslip])->output();
        $this->assertStringStartsWith('%PDF-', $pdfContents);
    }

    public function test_it_imports_payroll_runs_as_drafts_from_the_csv_template_format(): void
    {
        $csv = implode("\n", [
            'Title,Frequency,Pay Period Start,Pay Period End,Pay Date,Notes',
            'January 2027 Payroll,Monthly,2027-01-01,2027-01-31,2027-02-05,Imported run',
        ]);
        $request = Request::create('/payroll-runs/import', 'POST', [], [], [
            'file' => UploadedFile::fake()->createWithContent('runs.csv', $csv),
        ]);

        $response = app(PayrollRunController::class)->import($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertDatabaseHas('payroll_runs', [
            'title' => 'January 2027 Payroll',
            'status' => 'Draft',
            'notes' => 'Imported run',
        ], 'payroll_test');
    }
}
