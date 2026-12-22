<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\Employee;
use App\Models\SalaryStructure;
use App\Models\AttendanceDaily;
use App\Models\OvertimeRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Services\PayrollService;

class PayrollFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected CompanySetting $settings;
    protected PayrollService $pay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
        $this->settings = CompanySetting::withoutGlobalScopes()->where('company_id', $this->company->id)->first();
        $this->pay = app(PayrollService::class);
    }

    private function makeEmployee(string $phone, string $name, float $base, float $post = 0): array
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => $name, 'phone' => $phone, 'password' => 'pwd12345', 'status' => 'active',
        ]);
        $user->roles()->sync(Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first()->id);
        $emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => $name, 'phone' => $phone,
            'employee_no' => 'P' . substr($phone, -4), 'status' => 'onboarded', 'has_social_insurance' => true, 'entry_date' => '2019-01-01',
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        SalaryStructure::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id,
            'base_wage' => $base, 'post_allowance' => $post, 'attendance_bonus' => 100,
            'social_base' => null, 'special_deduction_monthly' => 0,
        ]);
        return [$user, $emp];
    }

    private function signIn(User $u): void
    {
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id ?: $this->company->id]);
    }

    private function daily(Employee $emp, string $date, string $status = 'normal', int $late = 0, int $early = 0): void
    {
        AttendanceDaily::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'work_date' => $date,
            'is_workday' => true, 'first_in' => '08:30:00', 'last_out' => '17:30:00',
            'work_minutes' => 450, 'required_minutes' => 450, 'late_minutes' => $late, 'early_minutes' => $early,
            'status' => $status, 'has_full_attendance' => ($late === 0 && $early === 0 && $status === 'normal'),
        ]);
    }

    public function test_full_attendance_payroll_numbers(): void
    {
        [, $emp] = $this->makeEmployee('13733330001', '张三', 4400);
        $this->daily($emp, '2026-11-02');
        $this->daily($emp, '2026-11-03');

        $c = $this->pay->computeItem($emp, $this->settings, '2026-11', 0);

        $this->assertSame(4500.0, (float) $c['gross']);            // 4400+100满勤
        $this->assertSame(100.0, (float) $c['attendance_bonus']);
        $this->assertTrue($c['full_attendance']);
        // 社保基数被下限 4420 修正：个人 10.5% = 464.10
        $this->assertSame(464.10, (float) $c['social_personal']);
        $this->assertSame(0.0, (float) $c['tax']);                  // 应纳税所得<0
        $this->assertSame(4035.90, (float) $c['net']);
    }

    public function test_unpaid_leave_deduction_and_no_bonus(): void
    {
        [, $emp] = $this->makeEmployee('13733330002', '李四', 4400);
        $personal = LeaveType::withoutGlobalScopes()->where('key', 'personal')->first();
        LeaveRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'leave_type_id' => $personal->id,
            'start_date' => '2026-11-03', 'end_date' => '2026-11-03', 'days' => 1, 'reason' => '事假', 'status' => 'approved',
        ]);
        $c = $this->pay->computeItem($emp, $this->settings, '2026-11', 0);

        $this->assertSame(0.0, (float) $c['attendance_bonus']);      // 有假无满勤
        $this->assertEqualsWithDelta(202.30, (float) $c['leave_deduct'], 0.01); // 4400/21.75
        $this->assertSame(4197.70, (float) $c['gross']);
    }

    public function test_late_deduction(): void
    {
        [, $emp] = $this->makeEmployee('13733330003', '王五', 4400);
        $this->daily($emp, '2026-11-04', 'late', 30);
        $c = $this->pay->computeItem($emp, $this->settings, '2026-11', 0);

        $this->assertEqualsWithDelta(12.65, (float) $c['attendance_deduct'], 0.03);
        $this->assertSame(0.0, (float) $c['attendance_bonus']);
    }

    public function test_overtime_pay_weekday_1_5x(): void
    {
        $this->settings->update(['overtime_pay_enabled' => true]);
        [, $emp] = $this->makeEmployee('13733330005', '赵六', 4400);
        OvertimeRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'work_date' => '2026-11-05',
            'start_at' => '2026-11-05 18:00:00', 'end_at' => '2026-11-05 20:00:00', 'hours' => 2,
            'reason' => '赶工', 'settlement' => 'pay', 'status' => 'approved',
        ]);
        $c = $this->pay->computeItem($emp, $this->settings, '2026-11', 0);
        // hourly=4400/174≈25.29；2h*1.5=75.87
        $this->assertEqualsWithDelta(75.87, (float) $c['overtime_pay'], 0.05);
    }

    public function test_tax_positive_for_high_salary(): void
    {
        [, $emp] = $this->makeEmployee('13733330006', '钱七', 20000);
        $c = $this->pay->computeItem($emp, $this->settings, '2026-11', 0);
        // 社保 20000*10.5%=2100；应纳税=20000-2100-5000=12900；税=12900*3%=387
        $this->assertSame(2100.0, (float) $c['social_personal']);
        $this->assertEqualsWithDelta(387.0, (float) $c['tax'], 0.01);
        $this->assertEqualsWithDelta(17513.0, (float) $c['net'], 0.01);
    }

    public function test_cumulative_tax_across_two_months(): void
    {
        [$u, $emp] = $this->makeEmployee('13733330007', '孙八', 20000);
        $this->pay->generate($this->company, '2026-11');
        $nov = PayrollItem::withoutGlobalScopes()->where('employee_id', $emp->id)->where('period', '2026-11')->first();
        $this->assertEqualsWithDelta(387.0, (float) $nov->tax, 0.01);

        $this->pay->generate($this->company, '2026-12');
        $dec = PayrollItem::withoutGlobalScopes()->where('employee_id', $emp->id)->where('period', '2026-12')->first();
        // 累计 25800 → 应缴 774；已缴 387 → 本月 387
        $this->assertEqualsWithDelta(387.0, (float) $dec->tax, 0.01);
    }

    public function test_generate_confirm_pay_with_receipt(): void
    {
        [, $emp] = $this->makeEmployee('13733330008', '周九', 4400);
        $boss = User::withoutGlobalScopes()->where('phone', '13107632710')->first();
        $this->signIn($boss);

        $this->post('/payroll/generate', ['period' => '2026-11'])->assertRedirect();
        $run = PayrollRun::withoutGlobalScopes()->where('period', '2026-11')->first();
        $this->assertNotNull($run);
        $this->assertSame('draft', $run->status);

        $this->post('/payroll/run/' . $run->id . '/confirm')->assertRedirect();
        $this->assertSame('confirmed', $run->fresh()->status);

        $item = PayrollItem::withoutGlobalScopes()->where('employee_id', $emp->id)->where('period', '2026-11')->first();
        $this->post('/payroll/item/' . $item->id . '/pay', [
            'receipt' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertRedirect();
        $item->refresh();
        $this->assertSame('paid', $item->status);
        $this->assertNotNull($item->receipt_path);
        $this->assertNotNull($item->paid_at);
    }

    public function test_employee_cannot_view_company_payroll(): void
    {
        [$u] = $this->makeEmployee('13733330009', '吴十', 4400);
        $this->signIn($u);
        $this->get('/payroll')->assertForbidden();
    }

    public function test_manual_days_prorates_by_month_workdays(): void
    {
        [, $emp] = $this->makeEmployee('13733330011', '手动工', 4400);
        // 上月无人打卡，人工指定实际计薪 10 天：日薪 = 4400 / 当月应出勤(23) = 191.30，应发 ≈ 1913.00
        $c = $this->pay->computeItem($emp, $this->settings, '2026-11', 0, 10.0);
        $this->assertSame(10.0, (float) $c['days_actual']);
        $this->assertEqualsWithDelta(1913.00, (float) $c['gross'], 0.05);

        // 指定为全勤天数 → 拿满整月 + 满勤奖
        $f = $this->pay->computeItem($emp, $this->settings, '2026-11', 0, (float) $c['days_expected']);
        $this->assertTrue($f['full_attendance']);
        $this->assertEqualsWithDelta(4500.0, (float) $f['gross'], 0.05);
    }

    public function test_set_item_days_endpoint_recomputes_and_persists(): void
    {
        [$boss] = $this->makeEmployee('13733330012', '手动老板', 4400);
        $boss->roles()->sync(Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'owner')->first()->id);
        $this->signIn($boss);

        $this->post('/payroll/generate', ['period' => '2026-11'])->assertRedirect();
        $run = PayrollRun::withoutGlobalScopes()->where('period', '2026-11')->first();
        $item = $run->items()->first();
        $this->post('/payroll/item/' . $item->id . '/days', ['days' => 10]);
        $item->refresh();
        $this->assertSame(10.0, (float) $item->manual_days);
        $this->assertEqualsWithDelta(1913.00, (float) $item->gross, 0.05);

        // 还原：置空 → 恢复按打卡自动核算
        $this->post('/payroll/item/' . $item->id . '/days', ['days' => '']);
        $item->refresh();
        $this->assertNull($item->manual_days);
    }

    public function test_manual_base_overrides_structure_wage(): void
    {
        [, $emp] = $this->makeEmployee('13733330013', '调薪工', 4400);
        // 上月按 3500 算：整月在职无旷工 → 应发=3500（覆盖结构里的 4400）
        $c = $this->pay->computeItem($emp, $this->settings, '2026-11', 0, null, 3500.0);
        $this->assertEqualsWithDelta(3500.0, (float) $c['base_wage'], 0.01);
        $this->assertEqualsWithDelta(3500.0, (float) $c['gross'], 0.01);

        // 调薪 3800 且只上 10 天：日薪=3800/23=165.22，应发≈1652.17
        $d = $this->pay->computeItem($emp, $this->settings, '2026-11', 0, 10.0, 3800.0);
        $this->assertEqualsWithDelta(3800.0, (float) $d['base_wage'], 0.01);
        $this->assertEqualsWithDelta(1652.17, (float) $d['gross'], 0.05);
    }

    public function test_mine_hides_company_social_portion(): void
    {
        [$u, $emp] = $this->makeEmployee('13733330010', '郑十一', 4400);
        PayrollItem::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'run_id' => 1, 'employee_id' => $emp->id, 'period' => '2026-11',
            'base_wage' => 4400, 'attendance_bonus' => 100, 'gross' => 4500,
            'social_personal' => 464.10, 'social_company' => 1135.94, 'tax' => 0, 'net' => 4035.90,
            'status' => 'confirmed',
        ]);
        $this->signIn($u);
        $res = $this->get('/payroll/mine');
        $res->assertOk()->assertSee('实发工资')->assertDontSee('五险单位');
    }
}