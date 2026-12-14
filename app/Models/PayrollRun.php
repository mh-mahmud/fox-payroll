<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    public const STATUSES = ['Draft', 'Processing', 'Completed', 'Cancelled'];

    protected $fillable = [
        'title',
        'frequency',
        'period_start',
        'period_end',
        'pay_date',
        'notes',
        'status',
        'employee_count',
        'gross_pay',
        'total_deductions',
        'net_pay',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'pay_date' => 'date',
        'employee_count' => 'integer',
        'gross_pay' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_pay' => 'decimal:2',
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(PayrollRunEntry::class);
    }
}
