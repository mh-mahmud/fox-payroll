<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SalaryComponent extends Model
{
    protected $fillable = [
        'name',
        'description',
        'type',
        'calculation_type',
        'amount',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function employeeSalaries(): BelongsToMany
    {
        return $this->belongsToMany(EmployeeSalary::class, 'employee_salary_components')
            ->withTimestamps();
    }
}
