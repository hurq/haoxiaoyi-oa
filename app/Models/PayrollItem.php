<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class PayrollItem extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'run_id', 'employee_id', 'period',
        'days_expected', 'days_actual', 'manual_days', 'manual_base', 'manual_net', 'manual_gross', 'full_attendance',
        'base_wage', 'attendance_bonus', 'post_allowance', 'commission', 'overtime_pay', 'other_add',
        'attendance_deduct', 'leave_deduct',
        'gross', 'social_personal', 'social_company', 'tax', 'net',
        'social_detail', 'tax_detail', 'breakdown',
        'status', 'paid_at', 'receipt_path', 'remark',
    ];

    protected $casts = [
        'full_attendance' => 'boolean',
        'days_expected' => 'decimal:1',
        'days_actual' => 'decimal:1',
        'manual_days' => 'decimal:1',
        'manual_base' => 'decimal:2',
        'manual_net' => 'decimal:2',
        'manual_gross' => 'decimal:2',
        'base_wage' => 'decimal:2',
        'attendance_bonus' => 'decimal:2',
        'post_allowance' => 'decimal:2',
        'commission' => 'decimal:2',
        'overtime_pay' => 'decimal:2',
        'other_add' => 'decimal:2',
        'attendance_deduct' => 'decimal:2',
        'leave_deduct' => 'decimal:2',
        'gross' => 'decimal:2',
        'social_personal' => 'decimal:2',
        'social_company' => 'decimal:2',
        'tax' => 'decimal:2',
        'net' => 'decimal:2',
        'social_detail' => 'array',
        'tax_detail' => 'array',
        'breakdown' => 'array',
        'paid_at' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function run()
    {
        return $this->belongsTo(PayrollRun::class, 'run_id');
    }
}