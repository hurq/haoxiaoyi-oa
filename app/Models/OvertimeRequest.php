<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class OvertimeRequest extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'employee_id', 'work_date', 'start_at', 'end_at', 'hours',
        'reason', 'settlement', 'status', 'approver_employee_id', 'approve_remark', 'approved_at',
    ];

    protected $casts = ['work_date' => 'date', 'start_at' => 'datetime', 'end_at' => 'datetime', 'hours' => 'decimal:2', 'approved_at' => 'datetime'];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
