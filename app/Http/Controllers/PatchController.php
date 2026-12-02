<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AttendancePatch;
use App\Services\AttendanceService;

class PatchController extends Controller
{
    public function __construct(private AttendanceService $service)
    {
    }

    public function index(Request $request)
    {
        $emp = $request->user()->employee;
        $patches = AttendancePatch::where('employee_id', $emp?->id)->orderByDesc('id')->get();
        return view('attendance.patch', compact('patches'));
    }

    public function store(Request $request)
    {
        $emp = $request->user()->employee;
        if (!$emp) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，暂时无法申请补卡。');
        }
        $data = $request->validate([
            'work_date' => ['required', 'date'],
            'type' => ['required', 'in:in,out'],
            'time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['work_date' => '补卡日期', 'type' => '类型', 'time' => '时间', 'reason' => '事由']);

        AttendancePatch::create($data + ['employee_id' => $emp->id, 'company_id' => $emp->company_id]);
        return redirect()->route('patch.index')->with('status', '补卡申请已提交，等待审批');
    }

    /** 审批人：有待办补卡的员工列表（按数据范围可见） */
    public function pending(Request $request)
    {
        $empIds = \App\Support\DataScope::employees($request->user())->pluck('id');
        $patches = AttendancePatch::whereIn('employee_id', $empIds)->where('status', 'pending')
            ->with('employee')->orderBy('id')->get();
        return view('attendance.patch_approve', compact('patches'));
    }

    public function approve(Request $request, AttendancePatch $patch)
    {
        $this->assertCanApprove($request, $patch);
        $this->service->approvePatch($patch, $request->user()->employee);
        \App\Support\Audit::record($request->user(), 'patch.approve', 'attendance_patch', $patch->id, ['work_date' => $patch->work_date->toDateString()], $request->ip());
        return back()->with('status', '已通过补卡');
    }

    public function reject(Request $request, AttendancePatch $patch)
    {
        $this->assertCanApprove($request, $patch);
        $this->service->rejectPatch($patch, $request->user()->employee, $request->get('remark'));
        \App\Support\Audit::record($request->user(), 'patch.reject', 'attendance_patch', $patch->id, [], $request->ip());
        return back()->with('status', '已驳回补卡');
    }

    private function assertCanApprove(Request $request, AttendancePatch $patch): void
    {
        $empIds = \App\Support\DataScope::employees($request->user())->pluck('id');
        abort_unless($empIds->contains($patch->employee_id), 403, '无权审批该员工');
        abort_if($patch->status !== 'pending', 400, '该申请已处理');
    }
}
