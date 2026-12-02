<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class EmployeeFile extends Model
{
    use HasCompany;

    public const TYPES = [
        'contract' => '劳动合同',
        'id_card' => '身份证',
        'diploma' => '学历证书',
        'other' => '其它存档',
    ];

    protected $fillable = [
        'company_id', 'employee_id', 'type', 'title', 'path', 'mime', 'size', 'uploaded_by',
    ];

    protected $casts = ['size' => 'integer'];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}