<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Models\OvertimeRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function __construct(
        private ScheduleService $schedule,
        private AttendanceService $attendance,
    ) {
    }

    /**
     * 法定年假额度（《职工带薪年休假条例》+实施办法）：
     * 累计工作满1年不满10年 5 天；满10不满20年 10 天；满20年 15 天；
     * 入职不满 1 年的当年按剩余日历天数折算。
     */
    public function annualQuota(Employee $emp, int $year): float
    {
        if (!$emp->entry_date) {
            return 0.0;
        }
        $entry = Carbon::parse($emp->entry_date);
        $yearEnd = Carbon::create($year, 12, 31)->endOfDay();
        if ($entry->gt($yearEnd)) {
            return 0.0;
        }
        $years = (int) floor($entry->diffInYears($yearEnd, false));
        if ($years >= 20) return 15.0;
        if ($years >= 10) return 10.0;
        if ($years >= 1) return 5.0;

        // 不满1年：按当年剩余天数折算 5 天
        $remainDays = (int) abs($entry->diffInDays($yearEnd, false)) + 1;
        return round($remainDays / 365 * 5, 1);
    }

    /** 请假区间按应出勤日折算天数（休息日/大周周六休息不计入） */
    public function countWorkdays(Employee $emp, string $start, string $end): float
    {
        $s = $this->attendance->settings($emp);
        $days = 0;
        $cur = Carbon::parse($start);
        $stop = Carbon::parse($end);
        while ($cur->lte($stop)) {
            if ($this->schedule->isWorkday($s, $cur->toDateString())) {
                $days += 1;
            }
            $cur->addDay();
        }
        return $days;
    }

    public function quotaFor(Employee $emp, LeaveType $type, int $year): ?float
    {
        if ($type->quota_days !== null) {
            return (float) $type->quota_days;
        }
        return match ($type->key) {
            'annual' => $this->annualQuota($emp, $year),
            default => null, // 不限额假种(病假医疗期/产假等走单次审批)
        };
    }

    public function remaining(Employee $emp, LeaveType $type, int $year): ?float
    {
        $quota = $this->quotaFor($emp, $type, $year);
        if ($quota === null) {
            return null;
        }
        $used = (float) (LeaveBalance::withoutGlobalScopes()
            ->where('employee_id', $emp->id)
            ->where('leave_type_id', $type->id)
            ->where('year', $year)->value('used_days') ?? 0);
        return max(0, $quota - $used);
    }

    public function approve(LeaveRequest $leave, ?Employee $approver): void
    {
        $emp = Employee::withoutGlobalScopes()->find($leave->employee_id);
        $type = LeaveType::withoutGlobalScopes()->find($leave->leave_type_id);
        $year = Carbon::parse($leave->start_date)->year;
        $days = (float) $leave->days;

        if ($type && $type->deduct_from_overtime) {
            $this->assertCompBalance($emp, $days);
        }

        if ($type && ($quota = $this->quotaFor($emp, $type, $year)) !== null) {
            $remaining = $this->remaining($emp, $type, $year);
            if ($remaining !== null && $days > $remaining) {
                throw ValidationException::withMessages([
                    'days' => "额度不足：剩余 {$remaining} 天，本次申请 {$days} 天",
                ]);
            }
            LeaveBalance::withoutGlobalScopes()->updateOrCreate(
                ['employee_id' => $emp->id, 'leave_type_id' => $type->id, 'year' => $year],
                ['company_id' => $leave->company_id, 'granted_days' => $quota]
            );
        }

        $leave->update([
            'status' => 'approved',
            'approver_employee_id' => $approver?->id,
            'approved_at' => now(),
        ]);

        // 消耗额度（仅当已归类假种且有额度约束时）
        if ($type) {
            LeaveBalance::withoutGlobalScopes()->updateOrCreate(
                ['employee_id' => $emp->id, 'leave_type_id' => $type->id, 'year' => $year],
                ['company_id' => $leave->company_id]
            );
            LeaveBalance::withoutGlobalScopes()->where('employee_id', $emp->id)
                ->where('leave_type_id', $type->id)->where('year', $year)
                ->increment('used_days', $days);
        }

        // 联动重算请假期间的每日考勤
        $cur = Carbon::parse($leave->start_date);
        $stop = Carbon::parse($leave->end_date);
        while ($cur->lte($stop)) {
            $this->attendance->recomputeDaily($emp, $cur->toDateString());
            $cur->addDay();
        }

        $this->notifyResult($leave, $emp, 'approved');
    }

    public function reject(LeaveRequest $leave, ?Employee $approver, ?string $remark = null): void
    {
        $leave->update([
            'status' => 'rejected',
            'approver_employee_id' => $approver?->id,
            'approve_remark' => $remark,
            'approved_at' => now(),
        ]);
        $emp = Employee::withoutGlobalScopes()->find($leave->employee_id);
        $this->notifyResult($leave, $emp, 'rejected');
    }

    private function notifyResult(LeaveRequest $leave, ?Employee $emp, string $result): void
    {
        if (!$emp || !$emp->user_id) {
            return;
        }
        $user = User::withoutGlobalScopes()->find($emp->user_id);
        if (!$user) {
            return;
        }
        $typeName = optional($leave->type)->name ?? '假期';
        app(NotificationService::class)->toUser(
            $user, 'leave_result', '请假申请' . ($result === 'approved' ? '已批准' : '被驳回'),
            $typeName . ' ' . $leave->days . ' 天（' . Carbon::parse($leave->start_date)->format('m-d')
            . '~' . Carbon::parse($leave->end_date)->format('m-d') . '）'
            . ($result === 'rejected' && $leave->approve_remark ? '，原因：' . $leave->approve_remark : ''),
            '/leave'
        );
    }

    public function cancel(LeaveRequest $leave): void
    {
        abort_unless($leave->status === 'pending', 400, '已审批的请假不可自行撤销');
        $leave->update(['status' => 'cancelled']);
    }

    /** 调休校验：已批且未消耗的调休加班时长(按 8h/天折算) */
    private function assertCompBalance(Employee $emp, float $days): void
    {
        $approvedHours = (float) (OvertimeRequest::withoutGlobalScopes()
            ->where('employee_id', $emp->id)
            ->where('settlement', 'comp')
            ->where('status', 'approved')
            ->sum('hours') ?? 0);
        $usedDays = (float) (LeaveBalance::withoutGlobalScopes()
            ->where('employee_id', $emp->id)
            ->whereHas('leaveType', fn ($q) => $q->where('deduct_from_overtime', true))
            ->sum('used_days') ?? 0);
        $available = $approvedHours - $usedDays * 8;
        if ($available < $days * 8) {
            throw ValidationException::withMessages([
                'days' => '可调休时长不足：现有 ' . round($available / 8, 1) . ' 天可调休',
            ]);
        }
    }
}
