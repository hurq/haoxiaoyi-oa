<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\Permission;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $company = $user->is_super_admin ? null : Company::find($user->company_id);
        $slugs = $user->permissionSlugs();
        // 中文名（避免给用户看英文 slug）
        $permissionNames = Permission::whereIn('slug', $slugs)->orderBy('group')->get()
            ->map(fn ($p) => [$p->slug, $p->name])->values()->all();

        // 首屏打卡概览（有员工档案才显示）
        $punch = null;
        $emp = $user->employee;
        if ($emp && in_array('attendance.punch', $slugs, true)) {
            $svc = app(\App\Services\AttendanceService::class);
            $summary = $svc->todaySummary($emp);
            $punch = [
                'summary' => $summary,
                'week' => $svc->week($emp),
                'streak' => $svc->streak($emp),
                'month' => $svc->monthAttended($emp),
                'next' => $summary['next_type'] ?? 'in',
                'first_in' => $summary['first_in'] ?? null,
                'workday' => (bool) ($summary['is_workday'] ?? true),
                'greeting' => $svc->greeting(),
                'points' => $svc->points($emp),
                'rank' => $svc->monthRank($emp),
                'star' => $company ? $svc->monthlyStar($company->id) : null,
                'restTip' => $svc->restTip($emp),
            ];
        }

        return view('dashboard', compact('user', 'company', 'slugs', 'permissionNames', 'punch'));
    }
}