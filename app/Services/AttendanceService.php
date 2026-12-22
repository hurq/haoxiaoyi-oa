<?php

namespace App\Services;

use App\Models\AttendanceDaily;
use App\Models\AttendancePatch;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\PunchRecord;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Carbon;

class AttendanceService
{
    public function __construct(
        private GeoService $geo,
        private ScheduleService $schedule,
    ) {
    }

    public function settings(Employee $emp): CompanySetting
    {
        return CompanySetting::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $emp->company_id]
        );
    }

    /**
     * 返回该员工可用于围栏判定的点位列表。
     * 多点位开关关闭 → 仅公司默认坐标（完全兼容历史行为）。
     * 开关开启且员工绑定了启用点位 → 这些点位；未绑定 → 仍回落到公司默认坐标。
     * @return array<int,array{lat:string|float,lng:string|float,radius:int,id:?int}>
     */
    public function punchTargets(Employee $emp, ?CompanySetting $s = null): array
    {
        $s = $s ?? $this->settings($emp);
        if (!$s->punch_multi_enabled) {
            return [['lat' => $s->geo_lat, 'lng' => $s->geo_lng, 'radius' => (int) $s->geo_radius_m, 'id' => null]];
        }
        $bound = $emp->punchLocations()->where('enabled', true)->get();
        if ($bound->isEmpty()) {
            return [['lat' => $s->geo_lat, 'lng' => $s->geo_lng, 'radius' => (int) $s->geo_radius_m, 'id' => null]];
        }
        return $bound->map(fn ($l) => ['lat' => $l->lat, 'lng' => $l->lng, 'radius' => (int) $l->radius_m, 'id' => $l->id])->all();
    }

    /**
     * 打卡。source: normal(定位打卡,受围栏约束) / outdoor(外勤) / patch(补卡)。
     */
    public function punch(
        Employee $emp,
        string $type,
        ?float $lat,
        ?float $lng,
        string $source = 'normal',
        ?string $photo = null,
        ?string $remark = null,
        ?string $ip = null,
        ?Carbon $at = null
    ): array {
        $at = $at ?? Carbon::now();
        $s = $this->settings($emp);

        // 解析可用打卡点位：多点位开启且该员工绑定了点位时，按绑定点位判定；否则回落到公司默认坐标
        $targets = $this->punchTargets($emp, $s);
        $distance = null;
        $inRange = false;
        $matchedId = null;
        $matchedDist = PHP_INT_MAX;
        foreach ($targets as $tg) {
            $d = $this->geo->distance((float) $tg['lat'], (float) $tg['lng'], $lat, $lng);
            if ($d === null) {
                continue;
            }
            if ($distance === null || $d < $distance) {
                $distance = $d;
            }
            if ($d <= (float) $tg['radius']) {
                $inRange = true;
                if ($d < $matchedDist) {
                    $matchedDist = $d;
                    $matchedId = $tg['id'];
                }
            }
        }

        $status = 'success';
        $reject = null;

        if ($source === 'normal') {
            if ($lat === null || $lng === null) {
                $status = 'rejected';
                $reject = '未获取到定位信息';
            } elseif (!$inRange) {
                $status = 'rejected';
                $reject = '超出打卡范围(最近点位' . $distance . '米)';
            }
        } elseif ($source === 'outdoor') {
            // 外勤打卡：需"公司允许外勤 + 该员工被授权"同时满足；通过后不受围栏约束
            if (!$s->allow_outdoor_punch) {
                $status = 'rejected';
                $reject = '公司未开启外勤打卡';
            } elseif (!$emp->outdoor_allowed) {
                $status = 'rejected';
                $reject = '你未被授权外勤打卡';
            }
        }

        $rec = PunchRecord::create([
            'company_id' => $emp->company_id,
            'employee_id' => $emp->id,
            'work_date' => $at->toDateString(),
            'at' => $at,
            'type' => $type,
            'lat' => $lat,
            'lng' => $lng,
            'distance_m' => $distance,
            'punch_location_id' => $inRange ? $matchedId : null,
            'in_range' => $source === 'normal' ? $inRange : null,
            'source' => $source,
            'photo' => $photo,
            'remark' => $remark,
            'status' => $status,
            'reject_reason' => $reject,
            'ip' => $ip,
        ]);

        if ($status === 'success') {
            $daily = $this->recomputeDaily($emp, $at->toDateString());
            return [
                'ok' => true, 'record' => $rec, 'distance' => $distance,
                'daily_status' => $daily->status,
                'late_minutes' => $daily->late_minutes,
                'early_minutes' => $daily->early_minutes,
            ];
        }
        return ['ok' => false, 'record' => $rec, 'distance' => $distance, 'message' => $reject];
    }

    /**
     * 今日班次进度：应上/已上/剩余工时、预计下班、下次打卡类型、当前状态。
     * 净工时口径与 expectedOutAt 一致：净工时 = (下班或此刻 − 上班) − 午休。
     */
    public function todaySummary(Employee $emp): array
    {
        $s = $this->settings($emp);
        $date = Carbon::today()->toDateString();
        $isWorkday = $this->schedule->isWorkday($s, $date);
        $required = $this->schedule->requiredMinutes($s, $date);
        $lunch = $this->schedule->lunchMinutes($s);

        $punches = PunchRecord::withoutGlobalScopes()
            ->where('company_id', $emp->company_id)
            ->where('employee_id', $emp->id)
            ->where('work_date', $date)
            ->where('status', 'success')
            ->orderBy('at')->get();
        $firstIn = $punches->where('type', 'in')->first();
        $lastOut = $punches->where('type', 'out')->last();

        $worked = 0;
        $expectedOut = null;
        if ($isWorkday && $firstIn) {
            $inAt = Carbon::parse($firstIn->at);
            $endAt = $lastOut ? Carbon::parse($lastOut->at) : Carbon::now();
            $worked = max(0, (int) $inAt->diffInMinutes($endAt, false) - $lunch);
            $expectedOut = $this->schedule->expectedOutAt($s, $inAt->format('H:i:s'), $date);
        }
        $remaining = max(0, $required - $worked);
        $nextType = $firstIn && !$lastOut ? 'out' : 'in';

        $daily = AttendanceDaily::withoutGlobalScopes()
            ->where('company_id', $emp->company_id)->where('employee_id', $emp->id)
            ->where('work_date', $date)->first();

        return [
            'is_workday' => $isWorkday,
            'required' => $required,
            'worked' => $worked,
            'remaining' => $remaining,
            'lunch' => $lunch,
            'expected_out' => $expectedOut,
            'next_type' => $nextType,
            'status' => $daily->status ?? null,
            'mood' => $daily->mood ?? null,
            'first_in' => $firstIn?->at ? Carbon::parse($firstIn->at)->format('H:i') : null,
        ];
    }

    /**
     * 重算某员工某天考勤汇总（幂等）。
     */
    public function recomputeDaily(Employee $emp, string $date): AttendanceDaily
    {
        $s = $this->settings($emp);
        $isWorkday = $this->schedule->isWorkday($s, $date);
        $required = $this->schedule->requiredMinutes($s, $date);

        $punches = PunchRecord::withoutGlobalScopes()
            ->where('company_id', $emp->company_id)
            ->where('employee_id', $emp->id)
            ->where('work_date', $date)
            ->where('status', 'success')
            ->orderBy('at')
            ->get();

        $ins = $punches->where('type', 'in');
        $outs = $punches->where('type', 'out');
        $firstIn = $ins->isNotEmpty() ? Carbon::parse($ins->first()->at) : null;
        $lastOut = $outs->isNotEmpty() ? Carbon::parse($outs->last()->at) : null;
        $outdoorCount = $punches->where('source', 'outdoor')->count();

        // 已批假当日：状态记为请假（优先于迟到/早退/缺卡判定）
        $onLeave = LeaveRequest::withoutGlobalScopes()
            ->where('company_id', $emp->company_id)
            ->where('employee_id', $emp->id)
            ->where('status', 'approved')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->exists();

        $workMinutes = 0;
        $late = 0;
        $early = 0;

        if ($isWorkday) {
            if ($firstIn && $lastOut) {
                $span = abs($lastOut->diffInMinutes($firstIn));
                $workMinutes = max(0, $span - $this->schedule->lunchMinutes($s));
            }
            if ($firstIn) {
                $latestStart = Carbon::parse($date . ' ' . $this->schedule->latestStart($s));
                if ($firstIn->gt($latestStart)) {
                    $late = (int) abs($firstIn->diffInMinutes($latestStart));
                }
            }
            if ($firstIn && $lastOut) {
                $expectedOutStr = $this->schedule->expectedOutAt($s, $firstIn->format('H:i:s'), $date);
                if ($expectedOutStr) {
                    $expectedOut = Carbon::parse($date . ' ' . $expectedOutStr);
                    if ($lastOut->lt($expectedOut)) {
                        $early = (int) abs($lastOut->diffInMinutes($expectedOut));
                    }
                }
            }
        }

        $status = $this->resolveStatus($isWorkday, $firstIn, $lastOut, $late, $early, $onLeave);
        $hasFull = $isWorkday && !$onLeave && $firstIn !== null && $lastOut !== null && $late === 0 && $early === 0;

        $detail = [
            'first_in' => $firstIn?->format('H:i:s'),
            'last_out' => $lastOut?->format('H:i:s'),
            'outdoor' => $outdoorCount,
            'on_leave' => $onLeave,
            'calc' => ['required' => $required, 'late' => $late, 'early' => $early],
        ];

        return AttendanceDaily::withoutGlobalScopes()->updateOrCreate(
            ['company_id' => $emp->company_id, 'employee_id' => $emp->id, 'work_date' => $date],
            [
                'is_workday' => $isWorkday,
                'first_in' => $firstIn?->format('H:i:s'),
                'last_out' => $lastOut?->format('H:i:s'),
                'work_minutes' => $workMinutes,
                'required_minutes' => $required,
                'late_minutes' => $late,
                'early_minutes' => $early,
                'outdoor_count' => $outdoorCount,
                'status' => $status,
                'has_full_attendance' => $hasFull,
                'detail' => $detail,
            ]
        );
    }

    private function resolveStatus(bool $isWorkday, ?Carbon $firstIn, ?Carbon $lastOut, int $late, int $early, bool $onLeave = false): string
    {
        if (!$isWorkday) {
            return 'rest';
        }
        if ($onLeave) {
            return 'leave';
        }
        if ($firstIn === null && $lastOut === null) {
            return 'absent';
        }
        if ($firstIn === null) {
            return 'missing_in';
        }
        if ($lastOut === null) {
            return 'missing_out';
        }
        if ($late > 0 && $early > 0) {
            return 'late_early';
        }
        if ($late > 0) {
            return 'late';
        }
        if ($early > 0) {
            return 'early';
        }
        return 'normal';
    }

    /** 补卡审批通过：写入一条补卡打卡记录并重算当日 */
    public function approvePatch(AttendancePatch $patch, Employee $approver): void
    {
        $emp = Employee::withoutGlobalScopes()->find($patch->employee_id);
        $at = Carbon::parse($patch->work_date->toDateString() . ' ' . $patch->time);

        PunchRecord::create([
            'company_id' => $patch->company_id,
            'employee_id' => $patch->employee_id,
            'work_date' => $patch->work_date->toDateString(),
            'at' => $at,
            'type' => $patch->type,
            'source' => 'patch',
            'remark' => '补卡: ' . $patch->reason,
            'status' => 'success',
        ]);

        $patch->update([
            'status' => 'approved',
            'approver_employee_id' => $approver?->id,
            'approved_at' => now(),
        ]);

        $this->recomputeDaily($emp, $patch->work_date->toDateString());
        $this->notifyPatch($patch, $emp, 'approved');
    }

    public function rejectPatch(AttendancePatch $patch, Employee $approver, ?string $remark = null): void
    {
        $patch->update([
            'status' => 'rejected',
            'approver_employee_id' => $approver?->id,
            'approve_remark' => $remark,
            'approved_at' => now(),
        ]);
        $this->notifyPatch($patch, Employee::withoutGlobalScopes()->find($patch->employee_id), 'rejected');
    }

    /* ================= 管理员代维护打卡（增删改） ================= */

    /** 新增/修正一条打卡（管理员权限），date=Y-m-d, time=H:i */
    public function adminPutPunch(Employee $emp, ?int $punchId, string $date, string $time, string $type, ?string $remark = null): PunchRecord
    {
        $at = Carbon::parse($date . ' ' . $time);
        if ($punchId) {
            $rec = PunchRecord::withoutGlobalScopes()->findOrFail($punchId);
            $rec->update(['at' => $at, 'work_date' => $date, 'type' => $type, 'remark' => $remark, 'source' => 'patch']);
        } else {
            $rec = PunchRecord::create([
                'company_id' => $emp->company_id, 'employee_id' => $emp->id,
                'work_date' => $date, 'at' => $at, 'type' => $type,
                'source' => 'patch', 'remark' => $remark, 'status' => 'success',
            ]);
        }
        $this->recomputeDaily($emp, $date);
        return $rec;
    }

    public function adminDeletePunch(PunchRecord $rec): void
    {
        $date = $rec->work_date->toDateString();
        $emp = Employee::withoutGlobalScopes()->find($rec->employee_id);
        $rec->delete();
        if ($emp) {
            $this->recomputeDaily($emp, $date);
        }
    }

    private function notifyPatch(AttendancePatch $patch, ?Employee $emp, string $result): void
    {
        if (!$emp || !$emp->user_id) {
            return;
        }
        $user = User::withoutGlobalScopes()->find($emp->user_id);
        if (!$user) {
            return;
        }
        app(NotificationService::class)->toUser(
            $user, 'patch_result', '补卡申请' . ($result === 'approved' ? '已通过' : '被驳回'),
            $patch->work_date->format('m-d') . ' ' . ($patch->type === 'in' ? '上班' : '下班') . '卡 ' . $patch->time
            . ($result === 'rejected' && $patch->approve_remark ? '，原因：' . $patch->approve_remark : ''),
            '/patch'
        );
    }

    /** 7 种心情（颜色区分） */
    public const MOODS = [
        ['label' => '元气满满', 'color' => '#F5B301'],
        ['label' => '开心', 'color' => '#5fbf7a'],
        ['label' => '平静', 'color' => '#4f9bd6'],
        ['label' => '一般', 'color' => '#9aa28f'],
        ['label' => '有点累', 'color' => '#a884d6'],
        ['label' => '需要专注', 'color' => '#e8834f'],
        ['label' => '有点低落', 'color' => '#e06c6c'],
    ];

    /** 本周（周一~周日）打卡与心情概览 */
    public function week(Employee $emp): array
    {
        $s = $this->settings($emp);
        $monday = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $sunday = $monday->copy()->addDays(6);
        $days = AttendanceDaily::where('employee_id', $emp->id)
            ->whereBetween('work_date', [$monday->toDateString(), $sunday->toDateString()])
            ->get()->keyBy(fn ($d) => Carbon::parse($d->work_date)->toDateString());
        $out = [];
        $labels = ['一', '二', '三', '四', '五', '六', '日'];
        for ($i = 0; $i < 7; $i++) {
            $date = $monday->copy()->addDays($i);
            $d = $days->get($date->toDateString());
            $out[] = [
                'wd' => $labels[$i],
                'day' => (int) $date->format('j'),
                'is_today' => $date->isToday(),
                'future' => $date->isFuture(),
                'workday' => $d ? (bool) $d->is_workday : $this->schedule->isWorkday($s, $date),
                'punched' => $d ? (bool) $d->first_in : false,
                'mood' => $d?->mood,
                'mood_color' => ($d && $d->mood !== null && isset(self::MOODS[$d->mood])) ? self::MOODS[$d->mood]['color'] : null,
            ];
        }
        return $out;
    }

    /** 连续打卡天数（到今天/昨天为止） */
    public function streak(Employee $emp): int
    {
        $cursor = Carbon::today();
        $d = AttendanceDaily::where('employee_id', $emp->id)->where('work_date', $cursor->toDateString())->first();
        if (!$d || !$d->first_in) {
            $cursor->subDay(); // 今天还没打，从昨天算
        }
        $streak = 0;
        for ($i = 0; $i < 90; $i++) {
            $rec = AttendanceDaily::where('employee_id', $emp->id)->where('work_date', $cursor->toDateString())->first();
            if ($rec && $rec->first_in) {
                $streak++;
            } elseif ($rec && !$rec->is_workday) {
                // 休息日不打断连续，但也不计入
            } else {
                break;
            }
            $cursor->subDay();
        }
        return $streak;
    }

    /** 本月已出勤天数 */
    public function monthAttended(Employee $emp): int
    {
        return AttendanceDaily::where('employee_id', $emp->id)
            ->where('work_date', '>=', Carbon::now()->startOfMonth()->toDateString())
            ->whereNotNull('first_in')->count();
    }

    /** 幂等加分（同一人同日同类型只记一次） */
    public function addPoints(Employee $emp, string $date, string $type, int $points, ?string $note = null): void
    {
        \App\Models\PointsLog::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $emp->company_id, 'employee_id' => $emp->id, 'work_date' => $date, 'type' => $type],
            ['points' => $points, 'note' => $note]
        );
    }

    /** 员工累计/本月积分 */
    public function points(Employee $emp, ?string $month = null): int
    {
        $q = \App\Models\PointsLog::withoutGlobalScopes()->where('employee_id', $emp->id);
        if ($month) {
            $start = Carbon::parse($month . '-01');
            $q->whereBetween('work_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
        }
        return (int) $q->sum('points');
    }

    /** 本月积分排名（该公司内） */
    public function monthRank(Employee $emp): array
    {
        $start = Carbon::now()->startOfMonth();
        $rows = \App\Models\PointsLog::withoutGlobalScopes()
            ->where('company_id', $emp->company_id)
            ->whereBetween('work_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->selectRaw('employee_id, sum(points) p')->groupBy('employee_id')->orderByDesc('p')->get();
        $rank = 0; $my = 0; $mePts = 0;
        foreach ($rows as $r) {
            $rank++;
            if ((int) $r->employee_id === (int) $emp->id) { $my = $rank; $mePts = (int) $r->p; break; }
        }
        return ['rank' => $my ?: ($rank + 1), 'total_people' => $rows->count(), 'me' => $mePts];
    }

    /** 本月之星（积分最高的员工） */
    public function monthlyStar(int $companyId): ?array
    {
        $start = Carbon::now()->startOfMonth();
        $top = \App\Models\PointsLog::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereBetween('work_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->selectRaw('employee_id, sum(points) p')->groupBy('employee_id')->orderByDesc('p')->first();
        if (!$top) {
            return null;
        }
        $emp = Employee::withoutGlobalScopes()->find($top->employee_id);
        return $emp ? ['name' => $emp->name, 'points' => (int) $top->p] : null;
    }

    /** 依据时间给一句问候 + 每日鼓励（离线、无需第三方） */
    public function greeting(): array
    {
        $h = (int) Carbon::now()->format('G');
        $hello = $h < 6 ? '夜深了' : ($h < 11 ? '早上好' : ($h < 13 ? '中午好' : ($h < 18 ? '下午好' : '晚上好')));
        $lines = [
            '新的一天，从准时开始。', '认真上班的样子，很闪光。', '今天也要元气满满呀。',
            '按时吃饭，早点休息。', '把小事做扎实，就是不平凡。', '愿今天顺顺利利。',
            '坚持，本身就是一种天赋。', '保持节奏，慢慢变好。', '别忘了给自己一点掌声。',
        ];
        $tip = $lines[(int) Carbon::now()->format('z') % count($lines)];
        return ['hello' => $hello, 'tip' => $tip];
    }

    /** 连休提醒：今天是否休息、下一个休息日 */
    public function restTip(Employee $emp): ?string
    {
        $s = $this->settings($emp);
        if (!$this->schedule->isWorkday($s, Carbon::today())) {
            return '今天是休息日，好好休息、好好充电';
        }
        if (!$this->schedule->isWorkday($s, Carbon::tomorrow())) {
            return '明天休息，今天站好最后一班岗';
        }
        return null;
    }
}
