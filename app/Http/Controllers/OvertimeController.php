<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\OvertimeRequest;
use App\Support\DataScope;

class OvertimeController extends Controller
{
    public function index(Request $request)
    {
        $emp = $request->user()->employee;
        $rows = OvertimeRequest::where('employee_id', $emp?->id)->orderByDesc('id')->get();
        $st = \App\Models\CompanySetting::withoutGlobalScopes()->where('company_id', $request->user()->company_id ?: current_company_id())->first();
        $payEnabled = (bool) ($st && $st->overtime_pay_enabled);
        return view('attendance.overtime', compact('rows', 'payEnabled'));
    }

    public function store(Request $request)
    {
        $emp = $request->user()->employee;
        if (!$emp) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，暂时无法使用加班功能。');
        }
        $data = $request->validate([
            'work_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['required', 'string', 'max:500'],
            'settlement' => ['nullable', 'in:pay,comp'],
        ], [], ['work_date' => '日期', 'start_time' => '开始', 'end_time' => '结束']);

        // 未开启加班费 → 强制默认调休
        $settings = \App\Models\CompanySetting::withoutGlobalScopes()->where('company_id', $emp->company_id)->first();
        $settlement = $data['settlement'] ?? ($settings && $settings->overtime_pay_enabled ? 'pay' : 'comp');
        if ($settings && !$settings->overtime_pay_enabled) {
            $settlement = 'comp';
        }

        $start = Carbon::parse($data['work_date'] . ' ' . $data['start_time']);
        $end = Carbon::parse($data['work_date'] . ' ' . $data['end_time']);
        $hours = round($start->diffInMinutes($end) / 60, 2);

        OvertimeRequest::create([
            'employee_id' => $emp->id,
            'company_id' => $emp->company_id,
            'work_date' => $data['work_date'],
            'start_at' => $start,
            'end_at' => $end,
            'hours' => $hours,
            'reason' => $data['reason'],
            'settlement' => $settlement,
        ]);

        return redirect()->route('overtime.index')->with('status', '加班申请已提交（' . $hours . ' 小时）');
    }

    public function pending(Request $request)
    {
        $empIds = DataScope::employees($request->user())->pluck('id');
        $rows = OvertimeRequest::whereIn('employee_id', $empIds)->where('status', 'pending')->with('employee')->get();
        return view('attendance.overtime_approve', compact('rows'));
    }

    public function approve(Request $request, OvertimeRequest $overtime)
    {
        $empIds = DataScope::employees($request->user())->pluck('id');
        abort_unless($empIds->contains($overtime->employee_id), 403);
        abort_if($overtime->status !== 'pending', 400);
        $overtime->update(['status' => 'approved', 'approver_employee_id' => $request->user()->employee?->id, 'approved_at' => now()]);
        $this->notify($overtime, true);
        \App\Support\Audit::record($request->user(), 'overtime.approve', 'overtime_request', $overtime->id, ['hours' => $overtime->hours], $request->ip());
        return back()->with('status', '已通过加班');
    }

    public function reject(Request $request, OvertimeRequest $overtime)
    {
        $empIds = DataScope::employees($request->user())->pluck('id');
        abort_unless($empIds->contains($overtime->employee_id), 403);
        abort_if($overtime->status !== 'pending', 400);
        $overtime->update(['status' => 'rejected', 'approver_employee_id' => $request->user()->employee?->id, 'approve_remark' => $request->get('remark'), 'approved_at' => now()]);
        $this->notify($overtime, false);
        \App\Support\Audit::record($request->user(), 'overtime.reject', 'overtime_request', $overtime->id, [], $request->ip());
        return back()->with('status', '已驳回加班');
    }

    private function notify(OvertimeRequest $o, bool $ok): void
    {
        $emp = \App\Models\Employee::withoutGlobalScopes()->find($o->employee_id);
        $user = $emp && $emp->user_id ? \App\Models\User::withoutGlobalScopes()->find($emp->user_id) : null;
        if (!$user) {
            return;
        }
        app(\App\Services\NotificationService::class)->toUser(
            $user, 'overtime_result', '加班申请' . ($ok ? '已通过' : '被驳回'),
            $o->work_date->format('m-d') . ' ' . $o->hours . ' 小时（' . ($o->settlement === 'pay' ? '计加班费' : '转调休') . '）',
            '/overtime'
        );
    }
}
