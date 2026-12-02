<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class LeaveType extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'key', 'name', 'paid', 'paid_ratio', 'quota_days',
        'deduct_from_overtime', 'require_attachment', 'sort', 'enabled', 'employee_visible',
    ];

    protected $casts = [
        'paid' => 'boolean',
        'quota_days' => 'decimal:1',
        'paid_ratio' => 'decimal:2',
        'deduct_from_overtime' => 'boolean',
        'require_attachment' => 'boolean',
        'enabled' => 'boolean',
        'employee_visible' => 'boolean',
    ];
}
