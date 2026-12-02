<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\AttendanceService;
use App\Services\ScheduleService;
use Illuminate\Support\Carbon;

/**
 * 日终考勤跑批：为指定日期补齐每个在职员工的每日考勤记录。
 * 未打卡且无已批假期的应出勤日 → 旷工(absent)，供薪资扣款与满勤判定。
 * 用法：php artisan oa:attendance-close [YYYY-MM-DD]，默认昨天。
 */
class AttendanceClose extends Command
{
    protected $signature = 'oa:attendance-close {date? : YYYY-MM-DD，默认昨天}';
    protected $description = '日终考勤跑批：补齐每日考勤，未打卡记旷工';

    public function handle(AttendanceService $attendance, ScheduleService $schedule): int
    {
        $date = $this->argument('date') ? Carbon::parse($this->argument('date'))->toDateString() : Carbon::yesterday()->toDateString();

        $companies = Company::withoutGlobalScopes()->where('status', 'active')->get();
        $absent = 0;
        $created = 0;

        foreach ($companies as $company) {
            $emps = Employee::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('status', 'onboarded')
                ->get();

            foreach ($emps as $emp) {
                // 入职前/离职后不记
                if ($emp->entry_date && Carbon::parse($emp->entry_date)->gt($date)) {
                    continue;
                }
                $exists = \App\Models\AttendanceDaily::withoutGlobalScopes()
                    ->where('employee_id', $emp->id)->where('work_date', $date)->exists();
                if ($exists) {
                    continue; // 已有记录（打过卡/已批假），跳过
                }
                $daily = $attendance->recomputeDaily($emp, $date);
                if ($daily->wasRecentlyCreated) {
                    $created++;
                }
                if ($daily->status === 'absent') {
                    $absent++;
                }
            }
        }

        $this->info("attendance-close {$date}: created={$created} absent={$absent}");
        return self::SUCCESS;
    }
}