<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Support\HasCompany;
use App\Models\EmployeeFile;

class Employee extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'user_id', 'department_id', 'manager_employee_id', 'employee_no',
        'name', 'phone', 'id_card', 'gender', 'position', 'bank_account', 'bank_name',
        'entry_date', 'probation_months', 'regularization_date', 'resignation_date',
        'status', 'employment_type', 'outdoor_allowed',
        'contract_status', 'contract_type', 'contract_start', 'contract_end',
        'contract_scan_path', 'contract_signed_at',
        'has_social_insurance', 'insurance_start_month', 'meta',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'regularization_date' => 'date',
        'resignation_date' => 'date',
        'contract_start' => 'date',
        'contract_end' => 'date',
        'contract_signed_at' => 'datetime',
        'has_social_insurance' => 'boolean',
        'outdoor_allowed' => 'boolean',
        'insurance_start_month' => 'date',
        'meta' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_employee_id');
    }

    public function files()
    {
        return $this->hasMany(EmployeeFile::class)->orderBy('type')->orderBy('id');
    }

    public function punchLocations()
    {
        return $this->belongsToMany(PunchLocation::class, 'employee_punch_location', 'employee_id', 'punch_location_id')
            ->withTimestamps();
    }

    /**
     * 劳动合同法第82条合规校验：用工之日起满1个月仍未签订书面合同的，存在双倍工资风险。
     * 返回：'ok' | 'need_sign'(入职>1个月未签) | 'warn_expiring'(临近到期)。
     */
    public function contractCompliance($warnDays = 30): string
    {
        if ($this->status === 'resigned' || $this->status === 'closed') {
            return 'ok';
        }
        if (in_array($this->contract_status, ['none', 'pending_sign'], true) && $this->entry_date) {
            if ($this->entry_date->lt(now()->subMonth())) {
                return 'need_sign';
            }
        }
        if ($this->contract_status === 'signed' && $this->contract_end
            && $this->contract_end->lte(now()->addDays($warnDays))) {
            return 'warn_expiring';
        }
        return 'ok';
    }

    public function scopeActive($q)
    {
        return $q->whereIn('status', ['pending', 'onboarded']);
    }
}
