<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * 解析当前公司：超管进入公司视图用 session；普通员工用自身 company_id。
 */
trait ResolvesCompany
{
    protected function resolveCompanyId(Request $request): ?int
    {
        if ($request->user()->is_super_admin) {
            return current_company_id();
        }
        return $request->user()->company_id ?: null;
    }
}
