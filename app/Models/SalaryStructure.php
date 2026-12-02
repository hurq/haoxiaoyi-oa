<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class SalaryStructure extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'employee_id', 'base_wage', 'post_allowance', 'attendance_bonus',
        'social_base', 'special_deduction_monthly', 'effective_from', 'enabled',
    ];

    protected $casts = [
        'base_wage' => 'decimal:2',
        'post_allowance' => 'decimal:2',
        'attendance_bonus' => 'decimal:2',
        'social_base' => 'decimal:2',
        'special_deduction_monthly' => 'decimal:2',
        'effective_from' => 'date',
        'enabled' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}