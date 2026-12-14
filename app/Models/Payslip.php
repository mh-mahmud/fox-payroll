<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payslip extends Model
{
    public const STATUSES = ['Generated', 'Downloaded'];

    protected $fillable = [
        'payroll_run_entry_id',
        'employee_id',
        'status',
        'generated_at',
        'downloaded_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'downloaded_at' => 'datetime',
    ];

    public function runEntry(): BelongsTo
    {
        return $this->belongsTo(PayrollRunEntry::class, 'payroll_run_entry_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
