<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use App\Support\HasCompany;

class Document extends Model
{
    use HasCompany;

    protected $fillable = [
        'company_id', 'owner_employee_id', 'title', 'category', 'content',
        'secret', 'file_path', 'file_name', 'file_mime', 'file_size', 'remark',
    ];

    protected $casts = ['secret' => 'boolean', 'file_size' => 'integer'];

    /** 敏感内容加密入库；读取时解密 */
    public function getPlainContentAttribute(): ?string
    {
        if (!$this->content) {
            return null;
        }
        return $this->secret ? Crypt::decryptString($this->content) : $this->content;
    }

    public function setContentPlain(?string $value): void
    {
        $this->content = ($value !== null && $this->secret) ? Crypt::encryptString($value) : $value;
    }

    public function owner()
    {
        return $this->belongsTo(Employee::class, 'owner_employee_id');
    }
}