<?php

namespace App\Support;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * 按角色数据范围过滤员工：self / dept(本部门及下属) / company / all。
 */
class DataScope
{
    public static function employees(User $user): Builder
    {
        $scope = $user->dataScope();
        $query = Employee::query();

        if ($user->is_super_admin) {
            // 平台超管：按当前租户上下文过滤（无上下文则不加限制）
            if ($cid = current_company_id()) {
                $query->where('company_id', $cid);
            }
            return $query;
        }

        switch ($scope) {
            case 'company':
            case 'all':
                return $query->where('company_id', $user->company_id);
            case 'dept':
                $me = $user->employee;
                if (!$me) {
                    return $query->where('id', $me?->id ?? 0);
                }
                $dept = $me->department_id ? Department::find($me->department_id) : null;
                if (!$dept) {
                    return $query->where('id', $me->id);
                }
                $ids = $dept->descendantIds();
                return $query->whereIn('department_id', $ids);
            case 'self':
            default:
                return $query->where('id', $user->employee?->id ?? 0);
        }
    }
}
