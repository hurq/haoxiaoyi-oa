<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveType;

class LeaveTypeController extends Controller
{
    public function index(Request $request)
    {
        $types = LeaveType::orderBy('sort')->orderBy('id')->get();
        $s = \App\Models\CompanySetting::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $request->user()->is_super_admin ? current_company_id() : $request->user()->company_id]
        );
        return view('leavetypes.index', compact('types', 's'));
    }

    public function update(Request $request, LeaveType $leaveType)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'paid_ratio' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'quota_days' => ['nullable', 'numeric', 'min:0', 'max:365'],
        ]);
        $leaveType->fill([
            'name' => $data['name'],
            'paid' => $request->boolean('paid'),
            'paid_ratio' => $data['paid_ratio'] ?? 100,
            'quota_days' => $data['quota_days'] ?: null,
            'require_attachment' => $request->boolean('require_attachment'),
            'employee_visible' => $request->boolean('employee_visible'),
            'enabled' => $request->boolean('enabled'),
        ]);
        $leaveType->save();
        return back()->with('status', "「{$leaveType->name}」已更新");
    }

    public function toggleMaster(Request $request)
    {
        $s = \App\Models\CompanySetting::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $request->user()->is_super_admin ? current_company_id() : $request->user()->company_id]
        );
        $s->leave_types_visible_to_employee = !$s->leave_types_visible_to_employee;
        $s->save();
        return back()->with('status', $s->leave_types_visible_to_employee ? '已对员工展示假期额度' : '已隐藏假期额度，员工只需提交请假');
    }
}