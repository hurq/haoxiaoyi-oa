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
            if ($run->exists) {
                PayrollItem::withoutGlobalScopes()->where('run_id', $run->id)->delete();
            }
            // 先落库批次以获得 run_id
            $run->fill(['status' => 'draft', 'company_id' => $company->id])->save();

            $employees = Employee::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->whereIn('status', ['onboarded', 'pending'])
                ->orderBy('id')->get();

            $totalGross = 0.0;
            $totalNet = 0.0;
            foreach ($employees as $emp) {
                $commission = (float) ($commissions[$emp->id] ?? 0);
                $calc = $this->computeItem($emp, $settings, $period, $commission);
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
    public function computeItem(Employee $emp, CompanySetting $settings, string $period, float $commission = 0.0): array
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
        $postAllowance = (float) $structure->post_allowance;
        $dailyWage = $base > 0 ? round($base / 21.75, 2) : 0.0;
        $hourly = $base > 0 ? round($base / (21.75 * 8), 2) : 0.0;

        $dailies = AttendanceDaily::withoutGlobalScopes()
            ->where('employee_id', $emp->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $daysExpected = $dailies->where('is_workday', true)->count();
        $daysActual = $dailies->filter(fn ($d) => $d->first_in !== null)->count();
        $lateSum = (int) $dailies->sum('late_minutes');
        $earlySum = (int) $dailies->sum('early_minutes');
        $absentDays = $dailies->where('status', 'absent')->count();

        // —— 无薪假 / 带薪比例假扣款 ——
        [$leaveDeduct, $leaveDays] = $this->leaveDeduction($emp, $settings, $start, $end, $dailyWage);

        $hasLeave = $leaveDays > 0;

        // —— 加班费（已批且结算方式=pay）——
        $overtimePay = $this->overtimePay($emp, $settings, $start, $end, $hourly);

        // —— 考勤扣款：迟到早退按分钟 + 旷工按日 ——
        $perMinute = $hourly > 0 ? $hourly / 60 : 0.0;
        $absentMultiplier = (float) ($settings->payroll_defaults['absent_multiplier'] ?? 1);
        $attendanceDeduct = round(($lateSum + $earlySum) * $perMinute + $absentDays * $dailyWage * $absentMultiplier, 2);

        $fullAttendance = $lateSum === 0 && $earlySum === 0 && $absentDays === 0 && !$hasLeave && $daysActual > 0;
        $attendanceBonus = $fullAttendance ? (float) $structure->attendance_bonus : 0.0;

        $gross = round(
            $base + $attendanceBonus + $postAllowance + $commission + $overtimePay
            - $attendanceDeduct - $leaveDeduct,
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
}