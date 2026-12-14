<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Payslip;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollRunProcessor
{
    public function __construct(private PayrollPeriodCalculator $periodCalculator) {}

    public function process(PayrollRun $payrollRun): PayrollRun
    {
        return DB::transaction(function () use ($payrollRun) {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($payrollRun->id);
            if ($run->status !== 'Draft') {
                throw ValidationException::withMessages([
                    'payroll_run' => 'Only draft payroll runs can be processed.',
                ]);
            }

            $run->update(['status' => 'Processing']);
            $employees = Employee::query()
                ->where(fn ($query) => $query->whereIn('employment_status', ['Active', 'Probation'])->orWhereNull('employment_status'))
                ->whereDoesntHave('salaryProfile', fn ($query) => $query->where('status', 'Inactive'))
                ->with('salaryProfile.components')
                ->orderBy('name')
                ->get();

            if ($employees->isEmpty()) {
                throw ValidationException::withMessages([
                    'payroll_run' => 'There are no eligible employees for this payroll run.',
                ]);
            }

            $grossPay = 0;
            $totalDeductions = 0;
            $netPay = 0;

            foreach ($employees as $employee) {
                $period = $this->periodCalculator->calculate($employee, $run->period_start, $run->period_end);
                $payroll = $period['payroll'];
                $summary = $period['summary'];
                $lossOfPayDays = (float) $payroll['loss_of_pay_days'];
                $components = $payroll['components']->map(fn (array $row) => [
                    'name' => $row['component']->name,
                    'type' => $row['component']->type,
                    'calculation_type' => $row['component']->calculation_type,
                    'configured_amount' => (float) $row['component']->amount,
                    'amount' => $row['amount'],
                ])->values();
                $details = [
                    'attendance' => [
                        'working_days' => $summary['working_days'],
                        'present_days' => max(0, $summary['working_days'] - $lossOfPayDays),
                        'effective_paid_days' => max(0, $summary['working_days'] - $lossOfPayDays),
                        'full_present_days' => $summary['present'],
                        'half_days' => $summary['half_days'],
                        'holidays' => $summary['holidays'],
                        'paid_leave' => $summary['paid_leave'],
                        'unpaid_leave' => $summary['unpaid_leave'],
                        'absent' => $summary['absent'],
                        'loss_of_pay_days' => $lossOfPayDays,
                        'overtime_hours' => $payroll['overtime_hours'],
                    ],
                    'component_earnings' => $payroll['component_earnings'],
                    'component_deductions' => $payroll['component_deductions'],
                    'loss_of_pay' => $payroll['loss_of_pay'],
                    'overtime_pay' => $payroll['overtime_pay'],
                    'components' => $components->all(),
                ];

                $run->entries()->create([
                    'employee_id' => $employee->id,
                    'employee_name' => $employee->name,
                    'employee_code' => $employee->employee_code,
                    'base_salary' => $payroll['basic_salary'],
                    'working_days' => $summary['working_days'],
                    'present_days' => max(0, $summary['working_days'] - $lossOfPayDays),
                    'loss_of_pay_days' => $lossOfPayDays,
                    'gross_pay' => $payroll['gross_pay'],
                    'total_deductions' => $payroll['component_deductions'],
                    'net_pay' => $payroll['net_salary'],
                    'details' => $details,
                ]);

                $grossPay += $payroll['gross_pay'];
                $totalDeductions += $payroll['component_deductions'];
                $netPay += $payroll['net_salary'];
            }

            $run->update([
                'status' => 'Completed',
                'employee_count' => $employees->count(),
                'gross_pay' => round($grossPay, 2),
                'total_deductions' => round($totalDeductions, 2),
                'net_pay' => round($netPay, 2),
            ]);

            return $run->fresh();
        });
    }

    public function generatePayslips(PayrollRun $payrollRun): int
    {
        return DB::transaction(function () use ($payrollRun) {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($payrollRun->id);
            if ($run->status !== 'Completed') {
                throw ValidationException::withMessages([
                    'payroll_run' => 'Payslips can only be generated for a completed payroll run.',
                ]);
            }

            $entries = $run->entries()->get();
            if ($entries->isEmpty()) {
                throw ValidationException::withMessages([
                    'payroll_run' => 'This payroll run has no employee entries.',
                ]);
            }

            $generatedAt = now();
            $generatedCount = 0;
            foreach ($entries as $entry) {
                $payslip = Payslip::query()->firstOrCreate(
                    ['payroll_run_entry_id' => $entry->id],
                    [
                        'employee_id' => $entry->employee_id,
                        'status' => 'Generated',
                        'generated_at' => $generatedAt,
                    ]
                );
                $generatedCount += (int) $payslip->wasRecentlyCreated;
            }

            return $generatedCount;
        });
    }
}
