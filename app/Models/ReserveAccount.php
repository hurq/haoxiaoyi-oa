<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class ReserveAccount extends Model
{
    use HasCompany;

    protected $fillable = ['company_id', 'name', 'holder_employee_id', 'opening_balance', 'threshold', 'balance', 'status'];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'threshold' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    public function transactions()
    {
        return $this->hasMany(ReserveTransaction::class, 'account_id');
    }

    public function holder()
    {
        return $this->belongsTo(Employee::class, 'holder_employee_id');
    }

    public function isLow(): bool
    {
        return (float) $this->balance <= (float) $this->threshold;
    }
}