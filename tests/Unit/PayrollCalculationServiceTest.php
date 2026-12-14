<?php

namespace Tests\Unit;

use App\Models\SalaryComponent;
use App\Services\PayrollCalculationService;
use PHPUnit\Framework\TestCase;

class PayrollCalculationServiceTest extends TestCase
{
    public function test_it_calculates_component_values_and_attendance_adjusted_pay(): void
    {
        $components = [
            new SalaryComponent([
                'name' => 'House Rent',
                'type' => 'earning',
                'calculation_type' => 'percentage',
                'amount' => 40,
            ]),
            new SalaryComponent([
                'name' => 'Medical Allowance',
                'type' => 'earning',
                'calculation_type' => 'fixed',
                'amount' => 1500,
            ]),
            new SalaryComponent([
                'name' => 'Transport Allowance',
                'type' => 'earning',
                'calculation_type' => 'fixed',
                'amount' => 2000,
            ]),
            new SalaryComponent([
                'name' => 'Provident Fund',
                'type' => 'deduction',
                'calculation_type' => 'percentage',
                'amount' => 12,
            ]),
            new SalaryComponent([
                'name' => 'Professional Tax',
                'type' => 'deduction',
                'calculation_type' => 'fixed',
                'amount' => 200,
            ]),
        ];

        $payroll = (new PayrollCalculationService())->calculate(15000, $components, 23, 3.5);

        $this->assertSame(9500.0, $payroll['component_earnings']);
        $this->assertSame(2000.0, $payroll['component_deductions']);
        $this->assertSame(2282.61, $payroll['loss_of_pay']);
        $this->assertSame(22217.39, $payroll['gross_pay']);
        $this->assertSame(20217.39, $payroll['net_salary']);
    }

    public function test_zero_working_days_do_not_produce_attendance_deductions_or_overtime_pay(): void
    {
        $payroll = (new PayrollCalculationService())->calculate(1000, [], 0, 2, 5);

        $this->assertSame(0.0, $payroll['loss_of_pay']);
        $this->assertSame(0.0, $payroll['overtime_pay']);
        $this->assertSame(1000.0, $payroll['net_salary']);
    }
}
