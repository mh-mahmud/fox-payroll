<?php

namespace App\Services;

use App\Models\SalaryComponent;
use Illuminate\Support\Collection;

class PayrollCalculationService
{
    public function componentAmount(SalaryComponent $component, float $basicSalary): float
    {
        $amount = (float) $component->amount;

        return round(
            $component->calculation_type === 'percentage'
                ? $basicSalary * $amount / 100
                : $amount,
            2
        );
    }

    public function calculate(
        float $basicSalary,
        iterable $components,
        float $workingDays = 0,
        float $lossOfPayDays = 0,
        float $overtimeHours = 0
    ): array {
        $componentRows = collect($components)->map(function (SalaryComponent $component) use ($basicSalary) {
            return [
                'component' => $component,
                'amount' => $this->componentAmount($component, $basicSalary),
            ];
        });

        $earnings = round($componentRows
            ->where('component.type', 'earning')
            ->sum('amount'), 2);
        $deductions = round($componentRows
            ->where('component.type', 'deduction')
            ->sum('amount'), 2);
        $dailyRate = $workingDays > 0 ? $basicSalary / $workingDays : 0;
        $lossOfPay = round($dailyRate * $lossOfPayDays, 2);
        $overtimeRate = $workingDays > 0 ? $dailyRate / 8 : 0;
        $overtimePay = round($overtimeRate * $overtimeHours, 2);
        $grossPay = round($basicSalary + $earnings - $lossOfPay + $overtimePay, 2);

        return [
            'components' => $componentRows,
            'component_earnings' => $earnings,
            'component_deductions' => $deductions,
            'daily_rate' => round($dailyRate, 2),
            'loss_of_pay_days' => $lossOfPayDays,
            'loss_of_pay' => $lossOfPay,
            'overtime_hours' => $overtimeHours,
            'overtime_rate' => round($overtimeRate, 2),
            'overtime_pay' => $overtimePay,
            'basic_salary' => round($basicSalary, 2),
            'gross_pay' => $grossPay,
            'net_salary' => round($grossPay - $deductions, 2),
        ];
    }
}
