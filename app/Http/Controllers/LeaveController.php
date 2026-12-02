<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\CompanySetting;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\Employee;
use App\Services\LeaveService;
use App\Support\DataScope;

class LeaveController extends Controller
{
    public function __construct(private LeaveService $service)
    {
    }

    /** 是否向员工展示具体假种/额度（总开关 + 角色是否管理者） */
    private function showTypesTo(Request $request): bool
    {
        if ($request->user()->hasPermission('leave.approve')) {
            return true; // 管理者总能看全量
        }
        $cid = $request->user()->is_super_admin ? current_company_id() : $request->user()->company_id;
        $s = CompanySetting::withoutGlobalScopes()->where('company_id', $cid)->first();
        return (bool) ($s && $s->leave_types_visible_to_employee);
    }

    public function index(Request $request)
    {
        $emp = $request->user()->employee;
        if (!$emp) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，暂时无法使用请假功能。');
        }
        $year = (int) $request->get('year', Carbon::now()->year);
        $showTypes = $this->showTypesTo($request);
        $canManage = $request->user()->hasPermission('leave.approve');
        // 额度卡：仅当总开关开启才显示（老板也不例外）
        $showQuota = $this->masterToggle($request);

        if ($canManage) {
            $types = LeaveType::where('enabled', true)->orderBy('sort')->get();
        } elseif ($showTypes) {
            $types = LeaveType::where('enabled', true)->where('employee_visible', true)->orderBy('sort')->get();
        } else {
            $types = collect(); // 员工盲提交
        }

        $balances = collect();
        if ($showQuota) {
            foreach ($types as $t) {
                $balances[$t->key] = [
                    'name' => $t->name,
                    'quota' => $this->service->quotaFor($emp, $t, $year),
                    'remaining' => $this->service->remaining($emp, $t, $year),
                ];
            }
        }

        $leaves = LeaveRequest::where('employee_id', $emp->id)
            ->with('type')->orderByDesc('id')->get();

        return view('leave.index', compact('types', 'balances', 'leaves', 'year', 'showTypes', 'showQuota'));
    }

    /** 公司总开关：假期额度是否展示 */
    private function masterToggle(Request $request): bool
    {
        $cid = $request->user()->is_super_admin ? current_company_id() : $request->user()->company_id;
        $s = CompanySetting::withoutGlobalScopes()->where('company_id', $cid)->first();
        return (bool) ($s && $s->leave_types_visible_to_employee);
    }

    public function store(Request $request)
    {
        $emp = $request->user()->employee;
        if (!$emp) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，暂时无法提交请假。');
        }
        $showTypes = $this->showTypesTo($request);

        $rules = [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'string'],
            'half_day' => ['nullable', 'boolean'],
            'half_period' => ['nullable', 'in:am,pm'],
        ];
        if ($showTypes) {
            $rules['leave_type_id'] = ['required', 'exists:leave_types,id'];
        }
        $data = $request->validate($rules, [], [
            'leave_type_id' => '假种', 'start_date' => '开始日期', 'end_date' => '结束日期', 'reason' => '事由',
        ]);

        $halfDay = $request->boolean('half_day');
        if ($halfDay && $data['start_date'] !== $data['end_date']) {
            return back()->withErrors(['start_date' => '半天假仅限同一天']);
        }

        $typeId = $showTypes ? ($data['leave_type_id'] ?? null) : null;
        $type = $typeId ? LeaveType::find($typeId) : null;
        if ($type && $type->require_attachment && empty($data['attachment'])) {
            return back()->withErrors(['attachment' => $type->name . '需要上传证明附件']);
        }

        $days = $this->service->countWorkdays($emp, $data['start_date'], $data['end_date']);
        if ($days <= 0) {
            return back()->withErrors(['start_date' => '所选区间均为休息日']);
        }
        if ($halfDay) {
            $days = 0.5;
        }

        LeaveRequest::create([
            'employee_id' => $emp->id,
            'company_id' => $emp->company_id,
            'leave_type_id' => $typeId,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'reason' => $data['reason'],
            'attachment' => $data['attachment'] ?? null,
            'days' => $days,
            'half_day' => $halfDay,
            'half_period' => $halfDay ? ($data['half_period'] ?? 'am') : null,
        ]);
        return redirect()->route('leave.index')->with('status', '请假申请已提交（' . $days . ' 天），等待审批');
    }

    public function cancel(Request $request, LeaveRequest $leave)
    {
        abort_unless($leave->employee_id === $request->user()->employee?->id, 403);
        $this->service->cancel($leave);
        return back()->with('status', '已撤销');
    }

    public function pending(Request $request)
    {
        $empIds = DataScope::employees($request->user())->pluck('id');
        $rows = LeaveRequest::whereIn('employee_id', $empIds)->where('status', 'pending')
            ->with(['employee', 'type'])->orderBy('id')->get();
        $allTypes = LeaveType::where('enabled', true)->orderBy('sort')->get();
        return view('leave.approve', compact('rows', 'allTypes'));
    }

    public function approve(Request $request, LeaveRequest $leave)
    {
        $empIds = DataScope::employees($request->user())->pluck('id');
        abort_unless($empIds->contains($leave->employee_id), 403, '无权审批该员工');
        abort_if($leave->status !== 'pending', 400, '该请假已处理');

        // 管理端可在批准时指定/更改假种（员工端隐藏假种时由审批归类）
        $typeId = $request->input('leave_type_id');
        if ($typeId && LeaveType::withoutGlobalScopes()->where('id', $typeId)->exists()) {
            $leave->update(['leave_type_id' => $typeId]);
            $leave->refresh();
        }

        try {
            $this->service->approve($leave, $request->user()->employee);
            \App\Support\Audit::record($request->user(), 'leave.approve', 'leave_request', $leave->id,
                ['days' => $leave->days, 'type' => optional($leave->type)->name], $request->ip());
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors());
        }
        return back()->with('status', '已批准，考勤已联动更新');
    }

    public function reject(Request $request, LeaveRequest $leave)
    {
        $empIds = DataScope::employees($request->user())->pluck('id');
        abort_unless($empIds->contains($leave->employee_id), 403);
        abort_if($leave->status !== 'pending', 400);
        $this->service->reject($leave, $request->user()->employee, $request->get('remark'));
        \App\Support\Audit::record($request->user(), 'leave.reject', 'leave_request', $leave->id, ['days' => $leave->days], $request->ip());
        return back()->with('status', '已驳回');
    }
}
