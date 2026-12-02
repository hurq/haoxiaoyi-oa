<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class AttendanceDaily extends Model
{
    use HasCompany;

    protected $table = 'attendance_daily';

    protected $fillable = [
        'company_id', 'employee_id', 'work_date', 'is_workday', 'first_in', 'last_out',
        'work_minutes', 'required_minutes', 'late_minutes', 'early_minutes', 'outdoor_count',
        'status', 'has_full_attendance', 'detail', 'mood',
    ];

    protected $casts = [
        'work_date' => 'date',
        'is_workday' => 'boolean',
        'has_full_attendance' => 'boolean',
        'detail' => 'array',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
