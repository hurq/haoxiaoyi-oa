<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class AttendancePatch extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'employee_id', 'work_date', 'type', 'time', 'reason', 'photo',
        'status', 'approver_employee_id', 'approve_remark', 'approved_at',
    ];

    protected $casts = ['work_date' => 'date', 'approved_at' => 'datetime'];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
