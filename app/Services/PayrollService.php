<?php

namespace App\Services;

use App\Models\AttendanceDaily;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SalaryStructure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(
        private ScheduleService $schedule,
        private SocialInsuranceService $social,
        private TaxService $tax,
    ) {
    }

    private function settings(int $companyId): CompanySetting
    {
        return CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $companyId]);
    }

    public function generate(Company $company, string $period, array $commissions = [], ?int $userId = null): PayrollRun
    {
        $settings = $this->settings($company->id);
        $run = PayrollRun::withoutGlobalScopes()->firstOrNew(['company_id' => $company->id, 'period' => $period]);

        if ($run->exists && $run->status !== 'draft') {
            throw ValidationException::withMessages(['period' => '该月已确认/发放，不能重新核算']);
        }

        return DB::transaction(function () use ($run, $company, $period, $settings, $commissions, $userId) {
            // 重算前先记住已有人工指定的计薪天数/当月底薪/录入金额，重算后自动沿用，避免手动设置被覆盖丢失
            $manualMap = $baseMap = $netMap = $grossMap = [];
            if ($run->exists) {
                $manualMap = PayrollItem::withoutGlobalScopes()->where('run_id', $run->id)
                    ->whereNotNull('manual_days')->pluck('manual_days', 'employee_id')->all();
                $baseMap = PayrollItem::withoutGlobalScopes()->where('run_id', $run->id)
                    ->whereNotNull('manual_base')->pluck('manual_base', 'employee_id')->all();
                $netMap = PayrollItem::withoutGlobalScopes()->where('run_id', $run->id)
                    ->whereNotNull('manual_net')->pluck('manual_net', 'employee_id')->all();
                $grossMap = PayrollItem::withoutGlobalScopes()->where('run_id', $run->id)
                    ->whereNotNull('manual_gross')->pluck('manual_gross', 'employee_id')->all();
                PayrollItem::withoutGlobalScopes()->where('run_id', $run->id)->delete();
            }
            // 先落库批次以获得 run_id
            $run->fill(['status' => 'draft', 'company_id' => $company->id])->save();

            $pStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth()->toDateString();
            $pEnd = Carbon::createFromFormat('Y-m', $period)->endOfMonth()->toDateString();

            // 在职 + 待入职，以及「离职日落在本工资月内」的员工（离职当月仍需结算工资）
            $employees = Employee::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where(function ($q) use ($pStart, $pEnd) {
                    $q->whereIn('status', ['onboarded', 'pending'])
                        ->orWhere(function ($q2) use ($pStart, $pEnd) {
                            $q2->whereIn('status', ['resigned', 'closed'])
                                ->whereNotNull('resignation_date')
                                ->whereBetween('resignation_date', [$pStart, $pEnd]);
                        });
                })
                ->orderBy('id')->get();

            $totalGross = 0.0;
            $totalNet = 0.0;
            foreach ($employees as $emp) {
                $commission = (float) ($commissions[$emp->id] ?? 0);
                $manual = array_key_exists($emp->id, $manualMap) ? (float) $manualMap[$emp->id] : null;
                $mBase = array_key_exists($emp->id, $baseMap) ? (float) $baseMap[$emp->id] : null;
                $mNet = array_key_exists($emp->id, $netMap) ? (float) $netMap[$emp->id] : null;
                $mGross = array_key_exists($emp->id, $grossMap) ? (float) $grossMap[$emp->id] : null;
                $calc = $this->computeItem($emp, $settings, $period, $commission, $manual, $mBase, $mNet, $mGross);
                PayrollItem::withoutGlobalScopes()->create($calc + [
                    'company_id' => $company->id,
                    'run_id' => $run->id,
                    'employee_id' => $emp->id,
                    'period' => $period,
                    'status' => 'draft',
                ]);
                $totalGross += $calc['gross'];
                $totalNet += $calc['net'];
            }

            $run->fill([
                'status' => 'draft',
                'employee_count' => $employees->count(),
                'total_gross' => round($totalGross, 2),
                'total_net' => round($totalNet, 2),
                'generated_by' => $userId,
            ])->save();

            return $run;
        });
    }

    /**
     * 计算单个员工某月工资条（纯计算，不落库）。
     */
    public function computeItem(Employee $emp, CompanySetting $settings, string $period, float $commission = 0.0, ?float $manualDays = null, ?float $manualBase = null, ?float $manualNet = null, ?float $manualGross = null): array
    {
        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $structure = SalaryStructure::withoutGlobalScopes()->firstOrCreate(
            ['employee_id' => $emp->id],
            [
                'company_id' => $emp->company_id,
                'base_wage' => 0, 'post_allowance' => 0,
                'attendance_bonus' => (float) ($settings->payroll_defaults['attendance_bonus'] ?? 100),
                'special_deduction_monthly' => 0,
            ]
        );

        $base = (float) $structure->base_wage;
        // 人工指定当月底薪（用于调薪：上月3500、本月3800）；设置后覆盖薪资结构的当前底薪并重算日薪/时薪。
        if ($manualBase !== null) {
            $base = max(0.0, $manualBase);
        }
        $postAllowance = (float) $structure->post_allowance;
        $dailyWage = $base > 0 ? round($base / 21.75, 2) : 0.0;
        $hourly = $base > 0 ? round($base / (21.75 * 8), 2) : 0.0;

        // 当月按排班(大小周/单双休)应出勤的工作日数，用于“上多少天班算多少钱”的离岗/旷工日薪折算。
        $monthWorkdays = 0;
        $mw = $start->copy();
        while ($mw->lte($end)) {
            if ($this->schedule->isWorkday($settings, $mw->toDateString())) {
                $monthWorkdays++;
            }
            $mw->addDay();
        }
        // 计薪日薪：按当月应上班天数折算贴合大小周；无排班数据时回退法定 21.75。
        $prorateDailyWage = ($base > 0 && $monthWorkdays > 0) ? round($base / $monthWorkdays, 2) : $dailyWage;

        // 人工录入实发金额（补录历史已发工资）：完全覆盖计算，应发默认=实发，社保/个税记 0。
        if ($manualNet !== null) {
            $net = max(0.0, $manualNet);
            $gross = $manualGross !== null ? max(0.0, $manualGross) : $net;
            $paidDays = $manualDays !== null ? max(0.0, min((float) $manualDays, $monthWorkdays)) : 0.0;
            return [
                'days_expected' => $monthWorkdays,
                'days_actual' => $paidDays,
                'manual_days' => $manualDays,
                'manual_base' => $manualBase,
                'manual_net' => $net,
                'manual_gross' => ($manualGross !== null ? max(0.0, $manualGross) : $net),
                'full_attendance' => false,
                'base_wage' => round($base, 2),
                'attendance_bonus' => 0,
                'post_allowance' => round($postAllowance, 2),
                'commission' => round($commission, 2),
                'overtime_pay' => 0,
                'other_add' => 0,
                'attendance_deduct' => 0,
                'leave_deduct' => 0,
                'gross' => round($gross, 2),
                'social_personal' => 0,
                'social_company' => 0,
                'tax' => 0,
                'net' => round($net, 2),
                'social_detail' => ['base' => 0, 'items' => []],
                'tax_detail' => [],
                'breakdown' => ['manual_amount' => true, 'days_paid' => $paidDays],
            ];
        }

        $dailies = AttendanceDaily::withoutGlobalScopes()
            ->where('employee_id', $emp->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        // 在职窗口（入职日/离职日截断到本月）
        $activeFrom = $emp->entry_date ? Carbon::parse($emp->entry_date)->max($start) : $start;
        $activeTo = $emp->resignation_date ? Carbon::parse($emp->resignation_date)->min($end) : $end;
        $fromStr = $activeFrom->toDateString();
        $toStr = $activeTo->toDateString();

        // 在职窗口内的考勤统计
        $activeDailies = $dailies->filter(fn ($d) => $d->work_date->toDateString() >= $fromStr && $d->work_date->toDateString() <= $toStr);
        // 应出勤 = 本月公司排班应上班天数（大小周/单双休自适应）；实际出勤 = 有打卡的工作日
        $daysExpected = $monthWorkdays;
        $daysActual = $activeDailies->filter(fn ($d) => $d->first_in !== null)->count();
        $lateSum = (int) $activeDailies->sum('late_minutes');
        $earlySum = (int) $activeDailies->sum('early_minutes');
        $absentDays = $activeDailies->where('status', 'absent')->count();

        // 非在职工作日：窗口外、且没有任何考勤记录的工作日（离职后跑批不再补记，不会与旷工重复）
        $nonEmpDays = 0;
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $ds = $cursor->toDateString();
            $outside = ($ds < $fromStr || $ds > $toStr);
            if ($outside && $this->schedule->isWorkday($settings, $ds)
                && !$dailies->contains(fn ($d) => $d->work_date->toDateString() === $ds)) {
                $nonEmpDays++;
            }
            $cursor->addDay();
        }

        // 计薪口径：
        //  - 已离职/关账，或本月存在旷工（有应上班却没打卡的日子）→ “没打卡都不计算”：
        //    按实际打卡出勤的工作日数正算（日薪×出勤天，封顶月薪），不再叠加迟到/旷工/请假重复扣。
        //  - 在职且无旷工 → 整月薪 − 迟到/请假/非在职折算扣款（行为不变）。
        $attendedMonth = $dailies->filter(fn ($d) => $d->is_workday && $d->first_in !== null)->count();
        $hasAbsent = $dailies->contains(fn ($d) => $d->status === 'absent');
        $isDeparted = in_array($emp->status, ['resigned', 'closed'], true) || $hasAbsent;

        // 人工指定计薪天数（上月没人打卡等场景，无需逐条补打卡）：按“计薪天数正算”，覆盖考勤。
        if ($manualDays !== null) {
            $attendedMonth = max(0.0, min((float) $manualDays, $monthWorkdays));
            $daysActual = $attendedMonth;
            $isDeparted = true;
            $lateSum = 0;
            $earlySum = 0;
            $absentDays = 0;
        }

        // —— 无薪假 / 带薪比例假扣款 ——
        [$leaveDeduct, $leaveDays] = $this->leaveDeduction($emp, $settings, $start, $end, $dailyWage);
        $hasLeave = $leaveDays > 0;

        // —— 加班费（已批且结算方式=pay）——
        $overtimePay = $this->overtimePay($emp, $settings, $start, $end, $hourly);

        // —— 考勤扣款 ——
        $perMinute = $hourly > 0 ? $hourly / 60 : 0.0;
        $absentMultiplier = (float) ($settings->payroll_defaults['absent_multiplier'] ?? 1);

        if ($isDeparted) {
            $daysActual = $attendedMonth;
            $payableBase = $attendedMonth >= $monthWorkdays ? $base : min($base, round($prorateDailyWage * $attendedMonth, 2));
            $nonEmploymentDeduct = round($base - $payableBase, 2);
            $attendanceDeduct = 0.0;
            $leaveDeduct = 0.0;
            $fullAttendance = $manualDays !== null && $attendedMonth >= $monthWorkdays;
        } else {
            $nonEmploymentDeduct = round($nonEmpDays * $dailyWage, 2);
            $attendanceDeduct = round(($lateSum + $earlySum) * $perMinute + $absentDays * $dailyWage * $absentMultiplier, 2);
            $fullAttendance = $lateSum === 0 && $earlySum === 0 && $absentDays === 0 && !$hasLeave && $daysActual > 0 && $nonEmpDays === 0;
        }
        $attendanceBonus = $fullAttendance ? (float) $structure->attendance_bonus : 0.0;

        $gross = round(
            $base + $attendanceBonus + $postAllowance + $commission + $overtimePay
            - $attendanceDeduct - $leaveDeduct - $nonEmploymentDeduct,
            2
        );
        $gross = max(0.0, $gross);

        // —— 五险（含起缴规则：入职满 N 个月才缴 / 员工指定起缴月） ——
        $rates = $settings->social_insurance_rates ?? [];
        $socialBase = (float) ($structure->social_base ?? $base);
        if ($this->insuranceApplies($settings, $emp, $start)) {
            $socialCalc = $this->social->compute($rates, $socialBase);
        } else {
            $socialCalc = ['base' => 0.0, 'personal' => 0.0, 'company' => 0.0, 'detail' => []];
        }

        // —— 个税累计预扣 ——
        $monthlyTaxable = max(0.0, round(
            $gross - $socialCalc['personal'] - TaxService::MONTHLY_THRESHOLD - (float) $structure->special_deduction_monthly,
            2
        ));
        [$cumBefore, $paidBefore] = $this->taxHistory($emp, $period);
        $cumIncluding = round($cumBefore + $monthlyTaxable, 2);
        $taxDue = $this->tax->cumulativeTax($cumIncluding);
        $monthTax = round(max(0.0, $taxDue - $paidBefore), 2);

        $net = round($gross - $socialCalc['personal'] - $monthTax, 2);

        return [
            'days_expected' => $daysExpected,
            'days_actual' => $daysActual,
            'manual_days' => $manualDays,
            'manual_base' => $manualBase,
            'manual_net' => null,
            'manual_gross' => null,
            'full_attendance' => $fullAttendance,
            'base_wage' => round($base, 2),
            'attendance_bonus' => round($attendanceBonus, 2),
            'post_allowance' => round($postAllowance, 2),
            'commission' => round($commission, 2),
            'overtime_pay' => round($overtimePay, 2),
            'other_add' => 0,
            'attendance_deduct' => $attendanceDeduct,
            'leave_deduct' => round($leaveDeduct, 2),
            'gross' => $gross,
            'social_personal' => $socialCalc['personal'],
            'social_company' => $socialCalc['company'],
            'tax' => $monthTax,
            'net' => $net,
            'social_detail' => ['base' => $socialCalc['base'], 'items' => $socialCalc['detail']],
            'tax_detail' => [
                'monthly_taxable' => $monthlyTaxable,
                'cumulative_taxable_before' => $cumBefore,
                'cumulative_taxable' => $cumIncluding,
                'tax_due_cumulative' => $taxDue,
                'tax_paid_before' => $paidBefore,
                'month_tax' => $monthTax,
            ],
            'breakdown' => [
                'late_minutes' => $lateSum,
                'early_minutes' => $earlySum,
                'absent_days' => $absentDays,
                'leave_days' => $leaveDays,
                'non_employment_days' => $nonEmpDays,
                'non_employment_deduct' => $nonEmploymentDeduct,
                'days_paid' => $daysActual,
                'is_departed' => $isDeparted,
            ],
        ];
    }

    private function leaveDeduction(Employee $emp, CompanySetting $settings, Carbon $start, Carbon $end, float $dailyWage): array
    {
        $leaves = LeaveRequest::withoutGlobalScopes()
            ->where('employee_id', $emp->id)
            ->where('status', 'approved')
            ->where('start_date', '<=', $end->toDateString())
            ->where('end_date', '>=', $start->toDateString())
            ->with('type')->get();

        $deduct = 0.0;
        $days = 0.0;
        foreach ($leaves as $lv) {
            $s = Carbon::parse($lv->start_date)->max($start);
            $e = Carbon::parse($lv->end_date)->min($end);
            if ($s->gt($e)) {
                continue;
            }
            $overlapDays = 0.0;
            $cur = $s->copy();
            while ($cur->lte($e)) {
                if ($this->schedule->isWorkday($settings, $cur->toDateString())) {
                    $overlapDays += 1;
                }
                $cur->addDay();
            }
            if ($lv->half_day) {
                $overlapDays = 0.5; // 半天假按 0.5 天扣
            }
            if ($overlapDays <= 0 || !$lv->type) {
                continue;
            }
            $days += $overlapDays;
            if (!$lv->type->paid) {
                $deduct += $dailyWage * $overlapDays;
            } elseif ((float) $lv->type->paid_ratio < 100) {
                $deduct += $dailyWage * (1 - (float) $lv->type->paid_ratio / 100) * $overlapDays;
            }
        }
        return [$deduct, $days];
    }

    private function overtimePay(Employee $emp, CompanySetting $settings, Carbon $start, Carbon $end, float $hourly): float
    {
        $rows = OvertimeRequest::withoutGlobalScopes()
            ->where('employee_id', $emp->id)
            ->where('status', 'approved')
            ->where('settlement', 'pay')
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        if (!$settings->overtime_pay_enabled) {
            return 0.0;
        }

        $pay = 0.0;
        foreach ($rows as $o) {
            $mult = $this->schedule->isWorkday($settings, $o->work_date->toDateString())
                ? (float) ($settings->ot_rate_weekday ?? 1.5)
                : (float) ($settings->ot_rate_restday ?? 2.0);
            $pay += (float) $o->hours * $hourly * $mult;
        }
        return round($pay, 2);
    }

    /**
     * 五险是否适用于该员工该工资月：
     * - 员工未参保(has_social_insurance=false) → 不缴
     * - 员工指定了 insurance_start_month → 该月起缴
     * - 公司规则 social_insurance_after_months=N（0=入职即缴）→ 入职满 N 个月的次月起缴
     */
    public function insuranceApplies(CompanySetting $settings, Employee $emp, Carbon $monthStart): bool
    {
        if (!$emp->has_social_insurance) {
            return false;
        }
        if ($emp->insurance_start_month) {
            return Carbon::parse($emp->insurance_start_month)->startOfMonth()->lte($monthStart);
        }
        $months = (int) ($settings->social_insurance_after_months ?? 0);
        if ($months <= 0 || !$emp->entry_date) {
            return true;
        }
        $start = Carbon::parse($emp->entry_date)->startOfMonth()->addMonths($months);
        return $start->lte($monthStart);
    }

    /** 本年此前各月的累计应纳税所得额与已预缴税额 */    private function taxHistory(Employee $emp, string $period): array
    {
        $year = substr($period, 0, 4);
        $items = PayrollItem::withoutGlobalScopes()
            ->where('employee_id', $emp->id)
            ->where('period', 'like', $year . '-%')
            ->where('period', '<', $period)
            ->get();

        $cum = 0.0;
        $paid = 0.0;
        foreach ($items as $it) {
            $cum += (float) ($it->tax_detail['monthly_taxable'] ?? 0);
            $paid += (float) $it->tax;
        }
        return [round($cum, 2), round($paid, 2)];
    }

    public function confirm(PayrollRun $run): void
    {
        $run->items()->update(['status' => 'confirmed']);
        $run->update(['status' => 'confirmed']);
    }

    /** 解锁：撤销确认（仅在尚未发放时允许），工资条回到草稿可重新核算。 */
    public function unconfirm(PayrollRun $run): void
    {
        if ($run->items()->where('status', 'paid')->exists()) {
            throw ValidationException::withMessages(['run' => '已有工资发放记录，不能解锁']);
        }
        $run->items()->update(['status' => 'draft']);
        $run->update(['status' => 'draft']);
    }

    public function pay(PayrollItem $item, ?string $receiptPath): void
    {
        $item->update(['status' => 'paid', 'paid_at' => now(), 'receipt_path' => $receiptPath]);

        $emp = Employee::withoutGlobalScopes()->find($item->employee_id);
        if ($emp && $emp->user_id) {
            $user = \App\Models\User::withoutGlobalScopes()->find($emp->user_id);
            if ($user) {
                app(NotificationService::class)->toUser(
                    $user, 'payroll_paid', '工资已发放',
                    $item->period . ' 实发 ' . $item->net . ' 元，点击查看工资条。', '/payroll/mine'
                );
            }
        }

        $run = PayrollRun::withoutGlobalScopes()->find($item->run_id);
        $pending = PayrollItem::withoutGlobalScopes()->where('run_id', $item->run_id)
            ->where('status', '!=', 'paid')->count();
        if ($pending === 0 && $run) {
            $run->update(['status' => 'paid']);
        }
    }

    /** 整批一键发放：把该月所有未发放的工资条标记为已发（凭证可选）。 */
    public function payAll(PayrollRun $run, array $actor = []): int
    {
        $items = $run->items()->where('status', '!=', 'paid')->get();
        $n = 0;
        foreach ($items as $item) {
            $this->pay($item, null);
            $n++;
        }
        if ($n > 0) {
            $run->update(['status' => 'paid']);
        }
        return $n;
    }

    /** 设置某条工资条的人工计薪天数/当月底薪/录入金额并就地重算（仅草稿批次可用）。 */
    public function setManualDays(PayrollItem $item, ?float $days, ?float $base = null, ?float $net = null, ?float $gross = null): PayrollItem
    {
        $run = PayrollRun::withoutGlobalScopes()->find($item->run_id);
        if ($run && $run->status !== 'draft') {
            throw ValidationException::withMessages(['days' => '该月已确认锁定，请先解锁再调整']);
        }
        $emp = Employee::withoutGlobalScopes()->find($item->employee_id);
        if (!$emp) {
            throw ValidationException::withMessages(['days' => '员工档案不存在']);
        }
        $settings = $this->settings($item->company_id);
        $calc = $this->computeItem($emp, $settings, $item->period, (float) $item->commission, $days, $base, $net, $gross);
        unset($calc['company_id']);
        $item->fill($calc)->save();

        if ($run) {
            $this->refreshRunTotals($run);
        }
        return $item->refresh();
    }

    /** 把整批未手动锁定的人一次设为“全勤”（计薪天数 = 应出勤）。 */
    public function setRunFullAttendance(PayrollRun $run): int
    {
        $n = 0;
        foreach ($run->items()->where('status', '!=', 'paid')->get() as $item) {
            $days = $item->days_expected > 0 ? (float) $item->days_expected : null;
            if ($days === null) {
                continue;
            }
            $this->setManualDays($item, $days);
            $n++;
        }
        return $n;
    }

    private function refreshRunTotals(PayrollRun $run): void
    {
        $items = PayrollItem::withoutGlobalScopes()->where('run_id', $run->id);
        $run->update([
            'employee_count' => (clone $items)->count(),
            'total_gross' => round((float) (clone $items)->sum('gross'), 2),
            'total_net' => round((float) (clone $items)->sum('net'), 2),
        ]);
    }

    /** 发放统计：本月 / 今年 / 累计已发放金额（按已发放工资条的实发合计）。 */
    public function paidStats(int $companyId): array
    {
        $base = PayrollItem::withoutGlobalScopes()
            ->where('company_id', $companyId)->where('status', 'paid');

        $month = Carbon::now()->format('Y-m');
        $year = Carbon::now()->format('Y');

        $monthPaid = (float) (clone $base)->where('period', $month)->sum('net');
        $yearPaid = (float) (clone $base)->where('period', 'like', $year . '-%')->sum('net');
        $totalPaid = (float) (clone $base)->sum('net');
        $totalGross = (float) (clone $base)->sum('gross');

        // 每月发放明细（仅已发放月份）
        $monthly = PayrollItem::withoutGlobalScopes()
            ->where('company_id', $companyId)->where('status', 'paid')
            ->selectRaw("period, COUNT(*) c, SUM(net) net, SUM(gross) gross, SUM(tax) tax, SUM(social_personal) social_personal")
            ->groupBy('period')->orderByDesc('period')->get();

        return [
            'month_paid' => round($monthPaid, 2),
            'year_paid' => round($yearPaid, 2),
            'total_paid' => round($totalPaid, 2),
            'total_gross' => round($totalGross, 2),
            'monthly' => $monthly,
        ];
    }
}