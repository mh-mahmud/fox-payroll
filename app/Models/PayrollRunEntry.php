<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PayrollRunEntry extends Model
{
    protected $fillable = [
        'payroll_run_id',
        'employee_id',
        'employee_name',
        'employee_code',
        'base_salary',
        'working_days',
        'present_days',
        'loss_of_pay_days',
        'gross_pay',
        'total_deductions',
        'net_pay',
        'details',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'working_days' => 'decimal:2',
        'present_days' => 'decimal:2',
        'loss_of_pay_days' => 'decimal:2',
        'gross_pay' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_pay' => 'decimal:2',
        'details' => 'array',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payslip(): HasOne
    {
        return $this->hasOne(Payslip::class);
    }
}
