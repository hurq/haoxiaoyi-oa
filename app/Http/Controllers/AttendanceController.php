<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Services\AttendanceService;
use App\Support\DataScope;
use App\Models\AttendanceDaily;
use App\Models\PunchRecord;
use App\Models\Employee;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $service)
    {
    }

    private function currentEmployee(Request $request)
    {
        return $request->user()->employee;
    }

    public function today(Request $request)
    {
        $emp = $request->user()->employee;
        if (!$emp) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，暂时无法打卡；请联系管理员在「员工管理」办理入职关联。');
        }
        $date = Carbon::today()->toDateString();

        $punches = PunchRecord::where('employee_id', $emp->id)->where('work_date', $date)->orderByDesc('at')->get();
        $daily = AttendanceDaily::where('employee_id', $emp->id)->where('work_date', $date)->first();
        $hasIn = $punches->where('type', 'in')->where('status', 'success')->isNotEmpty();
        $summary = $this->service->todaySummary($emp);
        $week = $this->service->week($emp);
        $streak = $this->service->streak($emp);
        $monthAttended = $this->service->monthAttended($emp);
        $moods = AttendanceService::MOODS;
        $todayMood = $daily?->mood;
        $greeting = $this->service->greeting();
        $pointsTotal = $this->service->points($emp);
        $rank = $this->service->monthRank($emp);
        $restTip = $this->service->restTip($emp);
        $cs = $this->service->settings($emp);
        $outdoorEnabled = (bool) ($cs->allow_outdoor_punch && $emp->outdoor_allowed);
        $targets = array_map(fn ($t) => ['lat' => (float) $t['lat'], 'lng' => (float) $t['lng'], 'radius' => (int) $t['radius']], $this->service->punchTargets($emp));

        return view('attendance.today', compact('emp', 'date', 'punches', 'daily', 'hasIn', 'summary', 'week', 'streak', 'monthAttended', 'moods', 'todayMood', 'greeting', 'pointsTotal', 'rank', 'restTip', 'outdoorEnabled', 'targets'));
    }

    public function punch(Request $request)
    {
        $emp = $this->currentEmployee($request);
        if (!$emp) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，暂时无法打卡。');
        }

        $data = $request->validate([
            'type' => ['required', 'in:in,out'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'source' => ['nullable', 'in:normal,outdoor'],
            'photo' => ['nullable', 'string'],
            'mood' => ['nullable', 'integer', 'between:0,6'],
        ]);

        $result = $this->service->punch(
            $emp,
            $data['type'],
            isset($data['lat']) ? (float) $data['lat'] : null,
            isset($data['lng']) ? (float) $data['lng'] : null,
            $data['source'] ?? 'normal',
            $data['photo'] ?? null,
            null,
            $request->ip()
        );

        if ($result['ok']) {
            // 心情打卡（可随上班/下班记录，重复打卡则覆盖为最新心情）
            if ($request->filled('mood')) {
                AttendanceDaily::where('employee_id', $emp->id)
                    ->where('work_date', Carbon::today()->toDateString())
                    ->update(['mood' => (int) $request->get('mood')]);
            }
            // 打卡积分（幂等，同日同类型只记一次）
            $today = Carbon::today()->toDateString();
            if ($data['type'] === 'in') {
                $this->service->addPoints($emp, $today, 'punch_in', 2, '上班打卡');
                if ((int) ($result['late_minutes'] ?? 0) === 0) {
                    $this->service->addPoints($emp, $today, 'ontime', 1, '准时到岗');
                }
            } else {
                $this->service->addPoints($emp, $today, 'punch_out', 1, '下班打卡');
            }
            $dist = $result['distance'];
            if ($data['type'] === 'in') {
                $late = (int) ($result['late_minutes'] ?? 0);
                $state = $late > 0 ? ('迟到 ' . $late . ' 分钟') : '正常到岗';
                $msg = '上班打卡成功（距公司 ' . $dist . ' 米）· ' . $state;
            } else {
                $map = ['normal' => '正常', 'late' => '迟到', 'early' => '早退', 'late_early' => '迟到+早退',
                    'missing_in' => '缺上班卡', 'missing_out' => '缺下班卡', 'absent' => '旷工', 'rest' => '休息日',
                    'leave' => '请假', 'outing' => '外勤'];
                $label = $map[$result['daily_status']] ?? ($result['daily_status'] ?: '已记录');
                $msg = '下班打卡成功（距公司 ' . $dist . ' 米）· 今日 ' . $label;
            }
            return redirect()->route('attendance.today')->with('status', $msg);
        }

        return redirect()->route('attendance.today')->with('error', '打卡失败：' . $result['message']);
    }

    public function index(Request $request)
    {
        $emp = $this->currentEmployee($request);
        abort_if(!$emp, 403);
        $month = $request->get('month', Carbon::now()->format('Y-m'));

        $rows = AttendanceDaily::where('employee_id', $emp->id)
            ->whereRaw("DATE_FORMAT(work_date, '%Y-%m') = ?", [$month])
            ->orderBy('work_date')->get();

        return view('attendance.index', compact('emp', 'rows', 'month'));
    }

    public function team(Request $request)
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $employees = DataScope::employees($request->user())->with('department')->get();
        $empIds = $employees->pluck('id');

        $dailies = AttendanceDaily::whereIn('employee_id', $empIds)
            ->whereRaw("DATE_FORMAT(work_date, '%Y-%m') = ?", [$month])
            ->get()->groupBy('employee_id');

        return view('attendance.team', compact('employees', 'dailies', 'month'));
    }

    /* ============ 方形日历视图（自己 / 指定员工） ============ */

    public function calendar(Request $request)
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $canSeeOthers = $request->user()->hasPermission('attendance.view');
        $employeeId = (int) $request->get('employee_id');

        $employees = collect();
        $emp = $request->user()->employee;

        if ($employeeId && $canSeeOthers) {
            $visible = DataScope::employees($request->user())->pluck('id');
            abort_unless($visible->contains($employeeId), 403, '无权查看该员工');
            $emp = Employee::find($employeeId) ?: $emp;
        }

        // 下拉列表按数据范围 + 当前公司过滤
        if ($canSeeOthers) {
            $employees = DataScope::employees($request->user())->with('department')->orderBy('name')->get();
        } else {
            $employees = collect();
        }

        abort_if(!$emp, 403, '当前账户未绑定员工档案');

        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = (clone $start)->endOfMonth();
        $rows = AttendanceDaily::where('employee_id', $emp->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get()->keyBy(fn ($d) => $d->work_date->format('Y-m-d'));

        return view('attendance.calendar', compact('month', 'emp', 'employees', 'rows', 'start', 'end'));
    }

    /** 点某天取打卡明细（JSON） */
    public function dayDetail(Request $request)
    {
        $emp = $request->user()->employee;
        $date = $request->get('date', Carbon::today()->toDateString());

        if ($request->get('employee_id')) {
            abort_unless($request->user()->hasPermission('attendance.view'), 403);
            $visible = DataScope::employees($request->user())->pluck('id');
            abort_unless($visible->contains((int) $request->get('employee_id')), 403, '无权查看该员工');
            $emp = Employee::find((int) $request->get('employee_id')) ?: $emp;
        }
        abort_if(!$emp, 403, '未绑定员工档案');

        $punches = PunchRecord::where('employee_id', $emp->id)->where('work_date', $date)
            ->orderBy('at')->get();
        $daily = AttendanceDaily::where('employee_id', $emp->id)->where('work_date', $date)->first();

        return response()->json([
            'employee' => $emp->name,
            'date' => $date,
            'punches' => $punches->map(fn ($p) => [
                'id' => $p->id, 'type' => $p->type, 'time' => $p->at->format('H:i:s'),
                'source' => $p->source, 'status' => $p->status, 'distance_m' => $p->distance_m,
                'remark' => $p->remark, 'reject_reason' => $p->reject_reason,
            ]),
            'daily' => $daily ? [
                'status' => $daily->status, 'first_in' => $daily->first_in, 'last_out' => $daily->last_out,
                'work_minutes' => $daily->work_minutes, 'late_minutes' => $daily->late_minutes,
                'early_minutes' => $daily->early_minutes,
            ] : null,
            'can_fix' => $request->user()->hasPermission('attendance.fix'),
        ]);
    }

    /* ============ 管理员代维护打卡（attendance.fix） ============ */

    public function fixStore(Request $request)
    {
        $data = $this->fixValidate($request);
        $emp = $this->fixEmployee($request, $data['employee_id']);
        $rec = $this->service->adminPutPunch($emp, null, $data['work_date'], $data['time'], $data['type'], $data['remark'] ?? '管理员补录');
        \App\Support\Audit::record($request->user(), 'attendance.punch_fix', 'punch_record', $rec->id,
            ['op' => 'create', 'employee' => $emp->name, 'date' => $data['work_date'], 'time' => $data['time'], 'type' => $data['type']], $request->ip());
        return back()->with('status', '已为该员工补录打卡');
    }

    public function fixUpdate(Request $request, PunchRecord $punch)
    {
        $data = $this->fixValidate($request);
        $emp = Employee::withoutGlobalScopes()->find($punch->employee_id);
        abort_if(!$emp, 404);
        // 允许改到别的日期：重算原日期与新日期
        $oldDate = $punch->work_date->toDateString();
        $this->service->adminPutPunch($emp, $punch->id, $data['work_date'], $data['time'], $data['type'], $data['remark'] ?? '管理员修改');
        if ($oldDate !== $data['work_date']) {
            $this->service->recomputeDaily($emp, $oldDate);
        }
        \App\Support\Audit::record($request->user(), 'attendance.punch_fix', 'punch_record', $punch->id,
            ['op' => 'update', 'employee' => $emp->name, 'date' => $data['work_date'], 'time' => $data['time']], $request->ip());
        return back()->with('status', '打卡记录已修改');
    }

    public function fixDestroy(Request $request, PunchRecord $punch)
    {
        $emp = Employee::withoutGlobalScopes()->find($punch->employee_id);
        $this->service->adminDeletePunch($punch);
        \App\Support\Audit::record($request->user(), 'attendance.punch_fix', 'punch_record', $punch->id,
            ['op' => 'delete', 'employee' => $emp->name ?? '', 'date' => $punch->work_date->toDateString()], $request->ip());
        return back()->with('status', '打卡记录已删除并重算当日考勤');
    }

    public function outdoor(Request $request)
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $empIds = DataScope::employees($request->user())->pluck('id');

        $rows = PunchRecord::whereIn('employee_id', $empIds)
            ->where('source', 'outdoor')
            ->whereRaw("DATE_FORMAT(work_date, '%Y-%m') = ?", [$month])
            ->with('employee.department')
            ->orderByDesc('at')
            ->get();

        return view('attendance.outdoor', compact('rows', 'month'));
    }

    private function fixValidate(Request $request): array
    {
        return $request->validate([
            'employee_id' => ['required', 'integer'],
            'work_date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
            'type' => ['required', 'in:in,out'],
            'remark' => ['nullable', 'string', 'max:120'],
        ], [], ['employee_id' => '员工', 'work_date' => '日期', 'time' => '时间', 'type' => '类型']);
    }

    private function fixEmployee(Request $request, int $employeeId): Employee
    {
        $visible = DataScope::employees($request->user())->pluck('id');
        abort_unless($visible->contains($employeeId), 403, '无权操作该员工');
        return Employee::findOrFail($employeeId);
    }
}
