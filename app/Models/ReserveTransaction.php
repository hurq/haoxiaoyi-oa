<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class ReserveTransaction extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'account_id', 'employee_id', 'type', 'amount', 'category',
        'description', 'attachment', 'voucher_path', 'occurred_at', 'status',
        'approver_employee_id', 'approve_remark', 'approved_at',
    ];

    protected $casts = ['amount' => 'decimal:2', 'occurred_at' => 'date', 'approved_at' => 'datetime'];

    public function account()
    {
        return $this->belongsTo(ReserveAccount::class, 'account_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}