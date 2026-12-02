<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class LeaveBalance extends Model
{
    use HasCompany;

    protected $fillable = ['company_id', 'employee_id', 'leave_type_id', 'year', 'granted_days', 'used_days'];

    protected $casts = ['granted_days' => 'decimal:1', 'used_days' => 'decimal:1'];

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }
}
