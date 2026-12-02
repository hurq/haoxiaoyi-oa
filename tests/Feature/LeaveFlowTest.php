<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\LeaveRequest;
use App\Models\LeaveBalance;
use App\Models\AttendanceDaily;
use App\Services\LeaveService;

class LeaveFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected LeaveService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
        $this->svc = app(LeaveService::class);
        // 本类测试的是"员工可见假种"模式
        \App\Models\CompanySetting::withoutGlobalScopes()
            ->where('company_id', $this->company->id)
            ->update(['leave_types_visible_to_employee' => true]);
    }

    private function makeEmployee(string $phone, string $name, string $roleSlug, ?string $entry = null): array
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => $name, 'phone' => $phone,
            'password' => 'pwd12345', 'status' => 'active',
        ]);
        $user->roles()->sync(Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', $roleSlug)->first()->id);
        $emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => $name,
            'phone' => $phone, 'employee_no' => 'L' . substr($phone, -4), 'status' => 'onboarded',
            'entry_date' => $entry, 'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        return [$user, $emp];
    }

    private function signIn(User $u): void
    {
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id ?: $this->company->id]);
    }

    public function test_statutory_annual_quota_by_service_years(): void
    {
        [, $emp10] = $this->makeEmployee('13822220001', '十年', 'employee', '2016-01-01');   // 满10年
        [, $emp20] = $this->makeEmployee('13822220002', '二十年', 'employee', '2001-01-01'); // 满20年
        [, $emp1]  = $this->makeEmployee('13822220003', '一年', 'employee', '2020-01-01');   // 满1年不满10
        [, $empNew] = $this->makeEmployee('13822220004', '新人', 'employee', '2026-06-01');  // 不满1年折算

        $this->assertSame(10.0, $this->svc->annualQuota($emp10, 2026));
        $this->assertSame(15.0, $this->svc->annualQuota($emp20, 2026));
        $this->assertSame(5.0, $this->svc->annualQuota($emp1, 2026));
        // 2026-06-01 -> 12-31 共 214 天，214/365*5 ≈ 2.9
        $this->assertEqualsWithDelta(2.9, $this->svc->annualQuota($empNew, 2026), 0.1);
    }

    public function test_leave_days_count_excludes_rest_days(): void
    {
        [, $emp] = $this->makeEmployee('13822220011', '张三', 'employee');
        // 种子锚点=2026-11-01(周日)→周一锚点2026-10-26；11-23 起为第4周(大周,周六上班)
        // 2026-11-23(一)~11-29(日)：周一~周五 5 天 + 周六(大周)1 天 + 周日休 = 6
        $days = $this->svc->countWorkdays($emp, '2026-11-23', '2026-11-29');
        $this->assertSame(6.0, (float) $days);
    }

    public function test_sick_leave_requires_attachment(): void
    {
        [$u] = $this->makeEmployee('13822220012', '李四', 'employee');
        $this->signIn($u);
        $sick = LeaveType::withoutGlobalScopes()->where('key', 'sick')->first();
        $this->post('/leave', [
            'leave_type_id' => $sick->id, 'start_date' => '2026-11-16', 'end_date' => '2026-11-17',
            'reason' => '感冒发烧',
        ])->assertSessionHasErrors('attachment');
    }

    public function test_personal_leave_approve_marks_attendance_as_leave(): void
    {
        [$u, $emp] = $this->makeEmployee('13822220013', '王五', 'employee');
        $this->signIn($u);
        $personal = LeaveType::withoutGlobalScopes()->where('key', 'personal')->first();

        $this->post('/leave', [
            'leave_type_id' => $personal->id, 'start_date' => '2026-11-17', 'end_date' => '2026-11-17',
            'reason' => '办事', 'attachment' => '无',
        ])->assertRedirect(route('leave.index'));

        $leave = LeaveRequest::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first();
        $this->assertSame('pending', $leave->status);
        $this->assertEqualsWithDelta(1.0, (float) $leave->days, 0.01);

        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->post('/leave/' . $leave->id . '/approve')->assertRedirect();
        $leave->refresh();
        $this->assertSame('approved', $leave->status);

        $daily = AttendanceDaily::withoutGlobalScopes()->where('employee_id', $emp->id)->where('work_date', '2026-11-17')->first();
        $this->assertNotNull($daily);
        $this->assertSame('leave', $daily->status);
        $this->assertFalse($daily->has_full_attendance);
    }

    public function test_annual_quota_insufficient_blocks_approval(): void
    {
        [$u, $emp] = $this->makeEmployee('13822220014', '赵六', 'employee', '2026-11-10'); // 折算≈0.1天
        $annual = LeaveType::withoutGlobalScopes()->where('key', 'annual')->first();

        $leave = LeaveRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'leave_type_id' => $annual->id,
            'start_date' => '2026-11-17', 'end_date' => '2026-11-20', 'days' => 4.0, 'reason' => '休年假', 'status' => 'pending',
        ]);

        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->post('/leave/' . $leave->id . '/approve')->assertSessionHasErrors('days');
        $leave->refresh();
        $this->assertSame('pending', $leave->status, '额度不足不得放行');
        $this->assertDatabaseMissing('leave_balances', ['employee_id' => $emp->id, 'used_days' => 4.0]);
    }

    public function test_annual_leave_success_grants_and_consumes_balance(): void
    {
        [$u, $emp] = $this->makeEmployee('13822220015', '钱七', 'employee', '2018-01-01'); // 年假5天
        $annual = LeaveType::withoutGlobalScopes()->where('key', 'annual')->first();
        $leave = LeaveRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'leave_type_id' => $annual->id,
            'start_date' => '2026-11-17', 'end_date' => '2026-11-18', 'days' => 2.0, 'reason' => '年假', 'status' => 'pending',
        ]);
        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->post('/leave/' . $leave->id . '/approve')->assertRedirect();

        $bal = LeaveBalance::withoutGlobalScopes()->where('employee_id', $emp->id)->where('year', 2026)->first();
        $this->assertNotNull($bal);
        $this->assertSame(5.0, (float) $bal->granted_days);
        $this->assertSame(2.0, (float) $bal->used_days);
        $this->assertEqualsWithDelta(3.0, $this->svc->remaining($emp, $annual, 2026), 0.01);
    }

    public function test_employee_cannot_access_leave_approval(): void
    {
        [$u] = $this->makeEmployee('13822220016', '孙八', 'employee');
        $this->signIn($u);
        $this->get('/leave/pending')->assertForbidden();
    }
}
