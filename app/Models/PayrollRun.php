<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class PayrollRun extends Model
{
    use HasCompany;

    protected $fillable = ['company_id', 'period', 'status', 'employee_count', 'total_gross', 'total_net', 'generated_by'];

    protected $casts = ['total_gross' => 'decimal:2', 'total_net' => 'decimal:2'];

    public function items()
    {
        return $this->hasMany(PayrollItem::class, 'run_id');
    }
}