<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\HasCompany;

class Department extends Model
{
    use HasCompany;

    protected $fillable = ['company_id', 'parent_id', 'name', 'code', 'path', 'manager_employee_id', 'sort', 'status'];

    public function parent()
    {
        return $this->belongsTo(Department::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Department::class, 'parent_id');
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function manager()
    {
        return $this->belongsTo(Employee::class, 'manager_employee_id');
    }

    /** 返回自身+所有子孙部门ID（基于物化路径 path LIKE '1/4/%' 或自身） */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        $children = Department::where('company_id', $this->company_id)
            ->where('path', 'like', rtrim($this->path, '/') . '/%')
            ->pluck('id')->all();
        return array_merge($ids, $children);
    }
}
