<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class PunchRecord extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'employee_id', 'work_date', 'at', 'type',
        'lat', 'lng', 'distance_m', 'in_range', 'source', 'photo', 'remark',
        'status', 'reject_reason', 'ip',
    ];

    protected $casts = [
        'work_date' => 'date',
        'at' => 'datetime',
        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
        'distance_m' => 'decimal:1',
        'in_range' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
