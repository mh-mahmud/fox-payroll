<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Authenticatable
{
    use HasFactory;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];

    public function getUserTypeAttribute(): string{return 'employee';}
    public function getStatusAttribute(): bool{return (bool) $this->login_status;}
    public function get_menu_data($type=null){return null;}
    public function get_permission_data($type=null){return null;}
    public function hasPermission($permission): bool{return false;}

    protected $casts = [
        'date_of_joining' => 'date',
        'date_of_birth' => 'date',
        'base_salary' => 'decimal:2',
        'login_status' => 'boolean',
        'reports_to' => 'integer',
    ];
    public function documents(){return $this->hasMany(EmployeeDocument::class);}
    public function weekendSetup(): BelongsTo{return $this->belongsTo(WeekendSetup::class);}
    public function reportsTo(): BelongsTo{return $this->belongsTo(self::class, 'reports_to');}
    public function directReports(): HasMany{return $this->hasMany(self::class, 'reports_to');}
    public function branchRecord(): BelongsTo{return $this->belongsTo(Branch::class, 'branch_id');}
    public function departmentRecord(): BelongsTo{return $this->belongsTo(Department::class, 'department_id');}
    public function designationRecord(): BelongsTo{return $this->belongsTo(Designation::class, 'designation_id');}
    public function salaryProfile(): HasOne{return $this->hasOne(EmployeeSalary::class);}
}
