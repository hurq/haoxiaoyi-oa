<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseItem extends Model
{
    protected $fillable = ['company_id', 'claim_id', 'expense_date', 'category', 'amount', 'remark', 'receipts'];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
        'receipts' => 'array',
    ];

    public function claim()
    {
        return $this->belongsTo(ExpenseClaim::class, 'claim_id');
    }

    public function categoryName(): string
    {
        return ExpenseClaim::CATEGORIES[$this->category] ?? $this->category;
    }
}
