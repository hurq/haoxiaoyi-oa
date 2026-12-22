<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\AttendanceDaily;
use App\Models\PunchRecord;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PayrollItem;
use App\Models\Employee;
use App\Models\Notification;
use App\Services\AttendanceService;
use App\Services\LeaveService;

/**
 * OA 业务开放接口（小程序/公众号/H5 复用同一套）。
 * 复用后端服务层与权限，返回统一 {code,msg,data}。
 */
class OaApiController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AttendanceService $attendance,
        private LeaveService $leave,
    ) {
    }

    private function emp(Request $request): ?Employee
    {
        return $request->user()->employee;
    }

    /** GET /api/v1/attendance/today 今日考勤概览 */
    public function today(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $date = $request->get('date', Carbon::today()->toDateString());
        $punches = PunchRecord::where('employee_id', $emp->id)->where('work_date', $date)
            ->where('status', 'success')->orderBy('at')->get(['type', 'at', 'source', 'distance_m']);
        $daily = AttendanceDaily::where('employee_id', $emp->id)->where('work_date', $date)->first();
        return $this->ok([
            'date' => $date,
            'punches' => $punches->map(fn ($p) => [
                'type' => $p->type, 'at' => $p->at->format('H:i:s'), 'source' => $p->source, 'distance_m' => $p->distance_m,
            ]),
            'status' => $daily->status ?? null,
            'mood' => $daily->mood ?? null,
            'work_minutes' => $daily->work_minutes ?? 0,
            'late_minutes' => $daily->late_minutes ?? 0,
            'outdoor_enabled' => (bool) ($this->attendance->settings($emp)->allow_outdoor_punch && $emp->outdoor_allowed),
            'targets' => array_map(fn ($t) => ['lat' => (float) $t['lat'], 'lng' => (float) $t['lng'], 'radius' => (int) $t['radius']], $this->attendance->punchTargets($emp)),
        ]);
    }

    /** POST /api/v1/attendance/punch  打卡 */
    public function punch(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $data = $request->validate([
            'type' => ['required', 'in:in,out'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'source' => ['nullable', 'in:normal,outdoor'],
            'photo' => ['nullable', 'string'],
            'mood' => ['nullable', 'integer', 'between:0,6'],
        ]);
        $r = $this->attendance->punch($emp, $data['type'], (float)$data['lat'], (float)$data['lng'], $data['source'] ?? 'normal', $data['photo'] ?? null);
        if (!$r['ok']) {
            return $this->fail($r['message'], 4004);
        }
        if (isset($data['mood'])) {
            \App\Models\AttendanceDaily::where('employee_id', $emp->id)
                ->where('work_date', $r['record']->work_date)
                ->update(['mood' => (int) $data['mood']]);
        }
        return $this->ok(['distance_m' => $r['distance'], 'at' => $r['record']->at->toIso8601String()], '打卡成功');
    }

    /** GET /api/v1/attendance/month?month=YYYY-MM  我的月度考勤 */
    public function month(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $rows = AttendanceDaily::where('employee_id', $emp->id)
            ->whereRaw("DATE_FORMAT(work_date, '%Y-%m') = ?", [$month])->orderBy('work_date')->get();
        return $this->ok([
            'month' => $month,
            'items' => $rows->map(fn ($d) => [
                'date' => $d->work_date->format('Y-m-d'), 'status' => $d->status,
                'mood' => $d->mood, 'mood_color' => ($d->mood !== null && isset(AttendanceService::MOODS[$d->mood])) ? AttendanceService::MOODS[$d->mood]['color'] : null,
                'first_in' => $d->first_in, 'last_out' => $d->last_out,
                'work_minutes' => $d->work_minutes, 'late_minutes' => $d->late_minutes, 'early_minutes' => $d->early_minutes,
            ]),
        ]);
    }

    /** GET /api/v1/leaves  我的请假记录 */
    public function myLeaves(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $rows = LeaveRequest::where('employee_id', $emp->id)->with('type')->orderByDesc('id')->get();
        return $this->ok($rows->map(fn ($l) => [
            'id' => $l->id, 'start' => $l->start_date->format('Y-m-d'), 'end' => $l->end_date->format('Y-m-d'),
            'days' => $l->days, 'status' => $l->status, 'reason' => $l->reason,
            'type' => $l->type?->name,
        ]));
    }

    /** POST /api/v1/leaves  提交请假（盲提交，假种由审批归类） */
    public function applyLeave(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
            'leave_type_id' => ['nullable', 'integer'],
            'half_day' => ['nullable', 'boolean'],
        ]);
        $days = $this->leave->countWorkdays($emp, $data['start_date'], $data['end_date']);
        if ($days <= 0) return $this->fail('所选区间均为休息日', 4005);
        $half = $request->boolean('half_day');
        if ($half) {
            if ($data['start_date'] !== $data['end_date']) return $this->fail('半天假仅限同一天', 4006);
            $days = 0.5;
        }
        $leave = LeaveRequest::create([
            'employee_id' => $emp->id, 'company_id' => $emp->company_id,
            'leave_type_id' => $data['leave_type_id'] ?? null,
            'start_date' => $data['start_date'], 'end_date' => $data['end_date'],
            'reason' => $data['reason'], 'days' => $days,
            'half_day' => $half, 'half_period' => $half ? 'am' : null,
        ]);
        return $this->ok(['id' => $leave->id, 'days' => $days], '已提交');
    }

    /** GET /api/v1/payslips  我的工资条（不含单位社保） */
    public function payslips(Request $request)
    {
        $emp = $this->emp($request);
        if (!$emp) return $this->fail('无员工档案', 4003);
        $rows = PayrollItem::where('employee_id', $emp->id)->where('status', '!=', 'draft')->orderByDesc('period')->get();
        return $this->ok($rows->map(fn ($p) => [
            'period' => $p->period,
            'base_wage' => $p->base_wage, 'attendance_bonus' => $p->attendance_bonus,
            'post_allowance' => $p->post_allowance, 'commission' => $p->commission, 'overtime_pay' => $p->overtime_pay,
            'attendance_deduct' => $p->attendance_deduct, 'leave_deduct' => $p->leave_deduct,
            'gross' => $p->gross, 'social_personal' => $p->social_personal, 'tax' => $p->tax, 'net' => $p->net,
            'status' => $p->status,
        ]));
    }

    /** GET /api/v1/messages  我的消息 */
    public function messages(Request $request)
    {
        $svc = app(\App\Services\NotificationService::class);
        $rows = $svc->queryFor($request->user())->limit(100)->get();
        return $this->ok($rows->map(fn ($n) => [
            'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'body' => $n->body,
            'link' => $n->link, 'is_read' => $n->is_read, 'created_at' => $n->created_at->toIso8601String(),
        ]));
    }

    /** GET /api/v1/messages/{id}  消息详情（打开即已读） */
    public function messageDetail(Request $request, int $id)
    {
        $svc = app(\App\Services\NotificationService::class);
        $n = $svc->queryFor($request->user())->where('id', $id)->first();
        if (!$n) return $this->fail('消息不存在', 4004);
        if (!$n->is_read) $n->update(['is_read' => 1]);
        return $this->ok([
            'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'body' => $n->body,
            'link' => $n->link, 'created_at' => $n->created_at->format('Y-m-d H:i'),
        ]);
    }
}