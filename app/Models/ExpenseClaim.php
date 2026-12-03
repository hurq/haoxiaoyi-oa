<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseClaim extends Model
{
    protected $fillable = [
        'company_id', 'bill_no', 'employee_id', 'title', 'category', 'total_amount', 'reason', 'status',
        'approver_employee_id', 'approved_at', 'approve_remark',
        'payer_employee_id', 'paid_at', 'payment_method', 'payment_voucher',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public const CATEGORIES = [
        'trip' => '差旅', 'travel' => '交通', 'meal' => '餐饮', 'office' => '办公',
        'reception' => '招待', 'comm' => '通讯', 'other' => '其他',
    ];

    public const STATUS_MAP = [
        'pending' => '待审批', 'approved' => '待付款', 'paid' => '已支付', 'rejected' => '已驳回', 'canceled' => '已撤销',
    ];

    public function items()
    {
        return $this->hasMany(ExpenseItem::class, 'claim_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function categoryName(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function statusName(): string
    {
        return self::STATUS_MAP[$this->status] ?? $this->status;
    }
}
