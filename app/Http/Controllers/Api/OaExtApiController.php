<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\AttendancePatch;
use App\Models\LeaveRequest;
use App\Models\ExpenseClaim;
use App\Models\AttendanceDaily;
use App\Services\LeaveService;
use App\Services\AttendanceService;
use App\Services\ExpenseService;
use App\Support\DataScope;
use App\Support\Audit;

/**
 * OA 扩展开放接口（微信小程序/公众号/H5 复用）：加班、补卡、审批、团队考勤、费用报销。
 * 统一响应体 {code,msg,data}；鉴权由 auth.api 中间件写入租户上下文。
 */
class OaExtApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private LeaveService $leave,
        private AttendanceService $attendance,
        private ExpenseService $expense,
    ) {
    }

    private function u(Request $r) { return $r->user(); }
    private function emp(Request $r): ?Employee { return $r->user()->employee; }
    private function can(Request $r, string $perm): bool
    {
        $u = $r->user();
        return $u->is_super_admin || $u->hasPermission($perm);
    }
    private function cid(): int { return current_company_id() ?: (int) request()->user()->company_id; }

    /** GET /api/v1/me/overview  首屏聚合：今日打卡状态 + 待办计数 */
    public function overview(Request $request)
    {
        $emp = $this->emp($request);
        $out = ['logged' => true, 'name' => $this->u($request)->name];
        if ($emp) {
            $out['today'] = $this->attendance->todaySummary($emp);
            $out['week'] = $this->attendance->week($emp);
            $out['streak'] = $this->attendance->streak($emp);
            $out['moods'] = AttendanceService::MOODS;
            $out['employee'] = ['id' => $emp->id, 'no' => $emp->employee_no, 'position' => $emp->position];
        }
        $out['caps'] = [
            'apply_leave' => $this->can($request, 'leave.apply'),
            'apply_overtime' => $this->can($request, 'overtime.apply'),
            'apply_patch' => $this->can($request, 'attendance.punch') && (bool) $emp,
            'approve' => $this->can($request, 'leave.approve') || $this->can($request, 'attendance.manage'),
            'expense' => $this->can($request, 'expense.apply'),
            'expense_approve' => $this->can($request, 'expense.approve'),
            'expense_pay' => $this->can($request, 'expense.pay'),
            'team' => $this->can($request, 'attendance.view') && $this->u($request)->dataScope() !== 'self',
            'employee_view' => $this->can($request, 'employee.view'),
            'employee_manage' => $this->can($request, 'employee.manage'),
            'payroll' => $this->can($request, 'payroll.manage') || $this->can($request, 'payroll.view.company'),
            'settings' => $this->can($request, 'system.settings'),
            'locations' => $this->can($request, 'attendance.manage'),
            'reserve' => $this->can($request, 'reserve.apply'),
            'reserve_approve' => $this->can($request, 'reserve.approve'),
        ];
        // 待办计数（仅审批者可见）
        $pend = ['leave' => 0, 'patch' => 0, 'overtime' => 0, 'expense' => 0, 'reserve' => 0];
        if ($this->can($request, 'leave.approve') || $this->can($request, 'attendance.manage')) {
            $ids = DataScope::employees($this->u($request))->pluck('id');
            if ($this->can($request, 'leave.approve')) $pend['leave'] = LeaveRequest::whereIn('employee_id', $ids)->where('status', 'pending')->count();
            if ($this->can($request, 'attendance.manage')) $pend['patch'] = AttendancePatch::whereIn('employee_id', $ids)->where('status', 'pending')->count();
            if ($this->can($request, 'attendance.manage')) $pend['overtime'] = OvertimeRequest::whereIn('employee_id', $ids)->where('status', 'pending')->count();
            if ($this->can($request, 'reserve.approve')) $pend['reserve'] = \App\Models\ReserveTransaction::whereIn('employee_id', $ids)->where('status', 'pending')->count();
        }
        if ($this->can($request, 'expense.approve')) {
            $ids = $ids ?? DataScope::employees($this->u($request))->pluck('id');
            $pend['expense'] = ExpenseClaim::where('company_id', $this->cid())->whereIn('employee_id', $ids)->where('status', 'pending')->count();
        }
        $out['pending'] = $pend;
        $out['unread'] = app(\App\Services\NotificationService::class)->unreadCount($this->u($request));
        return $this->ok($out);
    }

    // ===================== 加班 =====================
    /** GET /api/v1/overtime 我的加班 */
    public function myOvertime(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $rows = OvertimeRequest::where('employee_id', $emp->id)->orderByDesc('id')->get();
        return $this->ok($rows->map(fn ($o) => [
            'id' => $o->id, 'date' => $o->work_date->format('Y-m-d'),
            'start' => $o->start_at->format('H:i'), 'end' => $o->end_at->format('H:i'),
            'hours' => $o->hours, 'reason' => $o->reason, 'settlement' => $o->settlement,
            'status' => $o->status,
        ]));
    }

    /** POST /api/v1/overtime 申请加班 */
    public function applyOvertime(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $d = $request->validate([
            'work_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['required', 'string', 'max:500'],
            'settlement' => ['nullable', 'in:pay,comp'],
        ]);
        $st = \App\Models\CompanySetting::withoutGlobalScopes()->where('company_id', $emp->company_id)->first();
        $settlement = $d['settlement'] ?? ($st && $st->overtime_pay_enabled ? 'pay' : 'comp');
        if ($st && !$st->overtime_pay_enabled) $settlement = 'comp';
        $start = Carbon::parse($d['work_date'] . ' ' . $d['start_time']);
        $end = Carbon::parse($d['work_date'] . ' ' . $d['end_time']);
        $hours = round($start->diffInMinutes($end) / 60, 2);
        $o = OvertimeRequest::create([
            'employee_id' => $emp->id, 'company_id' => $emp->company_id, 'work_date' => $d['work_date'],
            'start_at' => $start, 'end_at' => $end, 'hours' => $hours, 'reason' => $d['reason'], 'settlement' => $settlement,
        ]);
        return $this->ok(['id' => $o->id, 'hours' => (string) $o->hours], '加班申请已提交');
    }

    // ===================== 补卡 =====================
    /** GET /api/v1/patches 我的补卡 */
    public function myPatches(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $rows = AttendancePatch::where('employee_id', $emp->id)->orderByDesc('id')->get();
        return $this->ok($rows->map(fn ($p) => [
            'id' => $p->id, 'date' => $p->work_date->format('Y-m-d'), 'type' => $p->type,
            'time' => $p->time, 'reason' => $p->reason, 'status' => $p->status, 'remark' => $p->approve_remark,
        ]));
    }

    /** POST /api/v1/patches 申请补卡 */
    public function applyPatch(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $d = $request->validate([
            'work_date' => ['required', 'date'],
            'type' => ['required', 'in:in,out'],
            'time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $p = AttendancePatch::create($d + ['employee_id' => $emp->id, 'company_id' => $emp->company_id]);
        return $this->ok(['id' => $p->id], '补卡申请已提交');
    }

    // ===================== 审批中心 =====================
    /** GET /api/v1/approvals/pending 待我审批（请假/加班/补卡） */
    public function pendingApprovals(Request $request)
    {
        if (!$this->can($request, 'leave.approve') && !$this->can($request, 'attendance.manage')) {
            return $this->fail('无权', 4031);
        }
        $u = $this->u($request);
        $ids = DataScope::employees($u)->pluck('id');
        $out = ['leave' => [], 'overtime' => [], 'patch' => []];
        if ($this->can($request, 'leave.approve')) {
            $out['leave'] = LeaveRequest::whereIn('employee_id', $ids)->where('status', 'pending')->with('employee', 'type')->get()
                ->map(fn ($l) => ['id' => $l->id, 'name' => optional($l->employee)->name, 'start' => $l->start_date->format('m-d'), 'end' => $l->end_date->format('m-d'), 'days' => $l->days, 'type' => optional($l->type)->name, 'reason' => $l->reason])->all();
        }
        if ($this->can($request, 'attendance.manage')) {
            $out['overtime'] = OvertimeRequest::whereIn('employee_id', $ids)->where('status', 'pending')->with('employee')->get()
                ->map(fn ($o) => ['id' => $o->id, 'name' => optional($o->employee)->name, 'date' => $o->work_date->format('m-d'), 'start' => $o->start_at->format('H:i'), 'end' => $o->end_at->format('H:i'), 'hours' => $o->hours, 'settlement' => $o->settlement, 'reason' => $o->reason])->all();
            $out['patch'] = AttendancePatch::whereIn('employee_id', $ids)->where('status', 'pending')->with('employee')->get()
                ->map(fn ($p) => ['id' => $p->id, 'name' => optional($p->employee)->name, 'date' => $p->work_date->format('Y-m-d'), 'type' => $p->type, 'time' => $p->time, 'reason' => $p->reason])->all();
        }
        return $this->ok($out);
    }

    public function approveLeave(Request $request, LeaveRequest $leave)
    {
        $this->assertApprove($request, 'leave.approve', $leave->employee_id);
        if ($leave->status !== 'pending') return $this->fail('该申请已处理', 4006);
        $this->leave->approve($leave, $this->emp($request));
        return $this->ok(null, '已通过');
    }

    public function rejectLeave(Request $request, LeaveRequest $leave)
    {
        $this->assertApprove($request, 'leave.approve', $leave->employee_id);
        if ($leave->status !== 'pending') return $this->fail('该申请已处理', 4006);
        $this->leave->reject($leave, $this->emp($request), $request->get('remark'));
        return $this->ok(null, '已驳回');
    }

    public function approveOvertime(Request $request, OvertimeRequest $overtime)
    {
        $this->assertApprove($request, 'attendance.manage', $overtime->employee_id);
        if ($overtime->status !== 'pending') return $this->fail('该申请已处理', 4006);
        $overtime->update(['status' => 'approved', 'approver_employee_id' => $this->emp($request)?->id, 'approved_at' => now()]);
        $this->notifyEmp($overtime->employee_id, '加班申请已通过', $overtime->work_date->format('m-d') . ' ' . $overtime->hours . ' 小时', '/overtime');
        Audit::record($request->user(), 'overtime.approve', 'overtime_request', $overtime->id, [], $request->ip());
        return $this->ok(null, '已通过');
    }

    public function rejectOvertime(Request $request, OvertimeRequest $overtime)
    {
        $this->assertApprove($request, 'attendance.manage', $overtime->employee_id);
        if ($overtime->status !== 'pending') return $this->fail('该申请已处理', 4006);
        $overtime->update(['status' => 'rejected', 'approver_employee_id' => $this->emp($request)?->id, 'approve_remark' => $request->get('remark'), 'approved_at' => now()]);
        $this->notifyEmp($overtime->employee_id, '加班申请被驳回', $overtime->work_date->format('m-d'), '/overtime');
        Audit::record($request->user(), 'overtime.reject', 'overtime_request', $overtime->id, [], $request->ip());
        return $this->ok(null, '已驳回');
    }

    public function approvePatch(Request $request, AttendancePatch $patch)
    {
        $this->assertApprove($request, 'attendance.manage', $patch->employee_id);
        if ($patch->status !== 'pending') return $this->fail('该申请已处理', 4006);
        $this->attendance->approvePatch($patch, $this->emp($request));
        return $this->ok(null, '已通过补卡');
    }

    public function rejectPatch(Request $request, AttendancePatch $patch)
    {
        $this->assertApprove($request, 'attendance.manage', $patch->employee_id);
        if ($patch->status !== 'pending') return $this->fail('该申请已处理', 4006);
        $this->attendance->rejectPatch($patch, $this->emp($request), $request->get('remark'));
        return $this->ok(null, '已驳回');
    }

    // ===================== 团队考勤 =====================
    /** GET /api/v1/attendance/team?date=YYYY-MM-DD */
    public function teamAttendance(Request $request)
    {
        if (!$this->can($request, 'attendance.view')) return $this->fail('无权查看', 4031, 200);
        $u = $this->u($request);
        if ($u->dataScope() === 'self') return $this->fail('仅本人考勤', 4032);
        $date = $request->get('date', Carbon::today()->toDateString());
        $emps = DataScope::employees($u)->whereIn('status', ['onboarded'])->get();
        $daily = AttendanceDaily::where('work_date', $date)->whereIn('employee_id', $emps->pluck('id'))->get()->keyBy('employee_id');
        $rows = $emps->map(function ($e) use ($daily) {
            $d = $daily->get($e->id);
            return ['employee_id' => $e->id, 'name' => $e->name, 'position' => $e->position,
                'status' => $d?->status ?? 'absent', 'first_in' => ($d && $d->first_in) ? Carbon::parse($d->first_in)->format('H:i') : null,
                'last_out' => ($d && $d->last_out) ? Carbon::parse($d->last_out)->format('H:i') : null, 'late_minutes' => $d?->late_minutes ?? 0];
        })->sortBy([['status', 'asc'], ['name', 'asc']])->values();
        return $this->ok(['date' => $date, 'items' => $rows, 'total' => $rows->count()]);
    }

    /** GET /api/v1/attendance/member?employee_id=&month=&date=  某成员具体考勤（当日打卡流水 + 当月概览） */
    public function memberAttendance(Request $request)
    {
        if (!$this->can($request, 'attendance.view')) return $this->fail('无权查看', 4031, 200);
        $u = $this->u($request);
        if ($u->dataScope() === 'self') return $this->fail('仅本人考勤', 4032);
        $eid = (int) $request->get('employee_id');
        if (!$eid) return $this->fail('缺少员工', 4003);
        if (!DataScope::employees($u)->pluck('id')->contains($eid)) return $this->fail('无权查看该员工', 4031);
        $emp = Employee::find($eid);
        if (!$emp) return $this->fail('员工不存在', 4004);
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $date = $request->get('date', Carbon::today()->toDateString());

        $monthDays = AttendanceDaily::where('employee_id', $eid)
            ->whereRaw("DATE_FORMAT(work_date, '%Y-%m') = ?", [$month])->orderBy('work_date')->get()
            ->map(fn ($d) => [
                'date' => $d->work_date->format('Y-m-d'), 'status' => $d->status,
                'first_in' => $d->first_in ? Carbon::parse($d->first_in)->format('H:i') : null,
                'last_out' => $d->last_out ? Carbon::parse($d->last_out)->format('H:i') : null,
                'work_minutes' => (int) $d->work_minutes, 'late_minutes' => (int) ($d->late_minutes ?? 0),
            ])->all();
        $stat = ['work' => 0, 'late' => 0, 'early' => 0, 'absent' => 0, 'leave' => 0];
        foreach ($monthDays as $d) {
            if (in_array($d['status'], ['normal', 'late', 'early', 'late_early', 'missing_in', 'missing_out'], true) && $d['first_in']) $stat['work']++;
            if ($d['status'] === 'late' || $d['status'] === 'late_early') $stat['late']++;
            if ($d['status'] === 'early' || $d['status'] === 'late_early') $stat['early']++;
            if ($d['status'] === 'absent') $stat['absent']++;
            if ($d['status'] === 'leave') $stat['leave']++;
        }
        $punches = \App\Models\PunchRecord::where('employee_id', $eid)->where('work_date', $date)->orderBy('at')->get()
            ->map(fn ($p) => [
                'id' => $p->id, 'type' => $p->type, 'time' => Carbon::parse($p->at)->format('H:i:s'),
                'source' => $p->source, 'status' => $p->status, 'distance_m' => $p->distance_m,
                'in_range' => (bool) $p->in_range, 'remark' => $p->remark,
            ])->all();
        return $this->ok([
            'employee' => ['id' => $emp->id, 'name' => $emp->name, 'position' => $emp->position, 'employee_no' => $emp->employee_no],
            'date' => $date, 'month' => $month, 'punches' => $punches, 'days' => $monthDays, 'stat' => $stat,
        ]);
    }

    // ===================== 费用报销 =====================
    /** GET /api/v1/expense/categories */
    public function expenseCategories()
    {
        return $this->ok(['categories' => ExpenseClaim::CATEGORIES, 'statuses' => ExpenseClaim::STATUS_MAP]);
    }

    /** GET /api/v1/expense 我的报销 */
    public function myExpenses(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $rows = ExpenseClaim::where('company_id', $this->cid())->where('employee_id', $emp->id)->latest('id')->limit(100)->get();
        return $this->ok($rows->map(fn ($c) => $this->expenseBrief($c))->all());
    }

    /** POST /api/v1/expense 提交报销 */
    public function createExpense(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        if (!$this->can($request, 'expense.apply')) return $this->fail('无报销权限', 4031);
        $d = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:' . implode(',', array_keys(ExpenseClaim::CATEGORIES))],
            'reason' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.date' => ['nullable', 'date'],
            'items.*.category' => ['nullable', 'in:' . implode(',', array_keys(ExpenseClaim::CATEGORIES))],
            'items.*.amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'items.*.remark' => ['nullable', 'string', 'max:200'],
            'items.*.receipts' => ['nullable'],
        ]);
        $claim = $this->expense->create($d, $emp, $this->u($request)->id);
        return $this->ok(['id' => $claim->id, 'bill_no' => $claim->bill_no, 'total_amount' => (float) $claim->total_amount], '报销已提交');
    }

    /** GET /api/v1/expense/{claim} 详情 */
    public function showExpense(Request $request, ExpenseClaim $claim)
    {
        $this->guardClaim($claim);
        $emp = $this->emp($request);
        $isOwner = $emp && (int) $claim->employee_id === (int) $emp->id;
        $canManage = $this->can($request, 'expense.approve') || $this->can($request, 'expense.pay');
        if (!$isOwner && !$canManage) return $this->fail('无权查看', 4031);
        if (!$isOwner && $canManage) {
            abort_unless(DataScope::employees($this->u($request))->pluck('id')->contains($claim->employee_id), 403);
        }
        $claim->load('items', 'employee');
        $data = $this->expenseBrief($claim);
        $data['reason'] = $claim->reason;
        $data['employee_name'] = optional($claim->employee)->name;
        $data['items'] = $claim->items->map(fn ($it) => [
            'date' => $it->expense_date->format('Y-m-d'), 'category' => $it->category,
            'category_name' => $it->categoryName(), 'amount' => (float) $it->amount,
            'remark' => $it->remark, 'receipts' => $it->receipts ?: [],
        ])->all();
        $data['approve_remark'] = $claim->approve_remark;
        $data['payment_method'] = $claim->payment_method;
        $data['can_approve'] = $this->can($request, 'expense.approve') && $claim->status === 'pending';
        $data['can_pay'] = $this->can($request, 'expense.pay') && $claim->status === 'approved';
        $data['can_cancel'] = $isOwner && $claim->status === 'pending';
        return $this->ok($data);
    }

    /** GET /api/v1/expense?scope=pending|payable|all 审批/付款队列 */
    public function expenseQueue(Request $request)
    {
        $scope = $request->get('scope', 'mine');
        $q = ExpenseClaim::where('company_id', $this->cid())->with('employee')->latest('id')->limit(100);
        if ($scope === 'pending') {
            if (!$this->can($request, 'expense.approve')) return $this->fail('无权', 4031);
            $ids = DataScope::employees($this->u($request))->pluck('id');
            $q->whereIn('employee_id', $ids)->where('status', 'pending');
        } elseif ($scope === 'payable') {
            if (!$this->can($request, 'expense.pay')) return $this->fail('无权', 4031);
            $q->where('status', 'approved');
        } elseif ($scope === 'all') {
            if (!$this->can($request, 'expense.approve') && !$this->can($request, 'expense.pay')) return $this->fail('无权', 4031);
            $q->whereIn('employee_id', DataScope::employees($this->u($request))->pluck('id'));
        } else {
            $emp = $this->emp($request);
            if (!$emp) return $this->fail('无员工档案', 4003);
            $q->where('employee_id', $emp->id);
        }
        return $this->ok($q->get()->map(fn ($c) => $this->expenseBrief($c))->all());
    }

    public function approveExpense(Request $request, ExpenseClaim $claim)
    {
        $this->guardClaim($claim);
        if (!$this->can($request, 'expense.approve')) return $this->fail('无权', 4031);
        if ($claim->status !== 'pending') return $this->fail('已处理', 4006);
        abort_unless(DataScope::employees($this->u($request))->pluck('id')->contains($claim->employee_id) || $this->u($request)->is_super_admin, 403);
        $this->expense->approve($claim, $this->emp($request), $request->get('remark'));
        return $this->ok(null, '已通过，转财务付款');
    }

    public function rejectExpense(Request $request, ExpenseClaim $claim)
    {
        $this->guardClaim($claim);
        if (!$this->can($request, 'expense.approve')) return $this->fail('无权', 4031);
        if ($claim->status !== 'pending') return $this->fail('已处理', 4006);
        abort_unless(DataScope::employees($this->u($request))->pluck('id')->contains($claim->employee_id) || $this->u($request)->is_super_admin, 403);
        $this->expense->reject($claim, $this->emp($request), $request->get('remark'));
        return $this->ok(null, '已驳回');
    }

    public function payExpense(Request $request, ExpenseClaim $claim)
    {
        $this->guardClaim($claim);
        if (!$this->can($request, 'expense.pay')) return $this->fail('无权', 4031);
        if ($claim->status !== 'approved') return $this->fail('仅已通过可付款', 4006);
        $d = $request->validate(['payment_method' => ['required', 'in:wechat,alipay,bank,cash'], 'voucher' => ['nullable', 'string', 'max:255']]);
        $this->expense->pay($claim, $this->emp($request), $d['payment_method'], $d['voucher'] ?? null);
        return $this->ok(null, '已标记付款');
    }

    public function cancelExpense(Request $request, ExpenseClaim $claim)
    {
        $this->guardClaim($claim);
        $emp = $this->emp($request);
        if (!$emp || (int) $claim->employee_id !== (int) $emp->id) return $this->fail('仅本人可撤销', 4031);
        if ($claim->status !== 'pending') return $this->fail('仅待审批可撤销', 4006);
        $this->expense->cancel($claim);
        return $this->ok(null, '已撤销');
    }

    /** GET /api/v1/expense/stats/month?month=YYYY-MM */
    public function expenseStats(Request $request)
    {
        if (!$this->can($request, 'expense.apply')) return $this->fail('无权', 4031);
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        return $this->ok($this->expense->monthStats($this->cid(), $month));
    }

    // ===================== helpers =====================
    private function guardClaim(ExpenseClaim $c): void
    {
        abort_unless((int) $c->company_id === $this->cid(), 403, '无权查看该报销');
    }

    private function expenseBrief(ExpenseClaim $c): array
    {
        return ['id' => $c->id, 'bill_no' => $c->bill_no, 'title' => $c->title, 'category' => $c->category,
            'category_name' => $c->categoryName(), 'total_amount' => (float) $c->total_amount, 'status' => $c->status,
            'status_name' => $c->statusName(), 'employee_name' => optional($c->employee)->name,
            'created_at' => $c->created_at->format('Y-m-d H:i')];
    }

    private function assertApprove(Request $request, string $perm, int $targetEmployeeId): void
    {
        abort_unless($this->can($request, $perm), 403, '无审批权限');
        abort_unless(DataScope::employees($this->u($request))->pluck('id')->contains($targetEmployeeId) || $this->u($request)->is_super_admin, 403, '无权审批该员工');
    }

    private function notifyEmp(?int $employeeId, string $title, string $body, string $link): void
    {
        $emp = $employeeId ? Employee::withoutGlobalScopes()->find($employeeId) : null;
        $user = $emp && $emp->user_id ? \App\Models\User::withoutGlobalScopes()->find($emp->user_id) : null;
        if ($user) {
            app(\App\Services\NotificationService::class)->toUser($user, 'approval_result', $title, $body, $link);
        }
    }
}
