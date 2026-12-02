<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\User;
use App\Models\Role;
use App\Models\Employee;
use App\Models\Department;
use App\Models\LeaveType;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\UserDevice;
use App\Models\LoginLog;

class MessageAndVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
    }

    private function makeEmployee(string $phone, string $name, string $roleSlug, ?string $entry = '2019-01-01'): array
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => $name, 'phone' => $phone, 'password' => 'pw123456', 'status' => 'active',
        ]);
        $user->roles()->sync(Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', $roleSlug)->first()->id);
        $emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => $name, 'phone' => $phone,
            'employee_no' => 'M' . substr($phone, -4), 'status' => 'onboarded', 'entry_date' => $entry,
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        return [$user, $emp];
    }

    private function signIn(User $u): void
    {
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id ?: $this->company->id]);
    }

    public function test_first_login_is_not_flagged_as_anomaly(): void
    {
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'])->assertRedirect();
        $log = LoginLog::withoutGlobalScopes()->where('success', true)->latest('id')->first();
        $this->assertFalse((bool) $log->is_anomalous, '首次登录应建立基线，不报异常');
    }

    public function test_new_device_after_history_is_flagged_and_notifies(): void
    {
        $uaOld = 'Mozilla/5.0 (Windows NT 10.0) Chrome/120';
        $uaNew = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile Safari';
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], ['HTTP_USER_AGENT' => $uaOld]);
        $this->post('/logout');
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], ['HTTP_USER_AGENT' => $uaNew]);

        $log = LoginLog::withoutGlobalScopes()->where('success', true)->latest('id')->first();
        $this->assertTrue((bool) $log->is_anomalous);
        $this->assertStringContainsString('新设备', $log->anomaly_reason);
        $this->assertTrue(
            Notification::withoutGlobalScopes()->where('type', 'login_anomaly')->exists(),
            '异常登录应发站内消息'
        );
    }

    public function test_device_becomes_trusted_after_two_logins(): void
    {
        $ua = 'Mozilla/5.0 (Macintosh) Safari/605';
        foreach (range(1, 2) as $i) {
            $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], ['HTTP_USER_AGENT' => $ua]);
            $this->post('/logout');
        }
        $dev = UserDevice::withoutGlobalScopes()->latest('id')->first();
        $this->assertTrue($dev->trusted);

        $before = LoginLog::withoutGlobalScopes()->count();
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], ['HTTP_USER_AGENT' => $ua]);
        $log = LoginLog::withoutGlobalScopes()->where('success', true)->latest('id')->first();
        $this->assertFalse((bool) $log->is_anomalous, '可信设备重复登录不应报警');
    }

    public function test_leave_approval_notifies_applicant(): void
    {
        [$empUser, $emp] = $this->makeEmployee('13455550001', '张三', 'employee');
        $personal = LeaveType::withoutGlobalScopes()->where('key', 'personal')->first();
        $leave = LeaveRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'leave_type_id' => $personal->id,
            'start_date' => '2026-11-17', 'end_date' => '2026-11-17', 'days' => 1, 'reason' => '办事', 'status' => 'pending',
        ]);
        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->post('/leave/' . $leave->id . '/approve')->assertRedirect();

        $note = Notification::withoutGlobalScopes()->where('user_id', $empUser->id)->where('type', 'leave_result')->first();
        $this->assertNotNull($note);
        $this->assertStringContainsString('已批准', $note->title);

        // 张三登录看到消息与未读角标
        $this->signIn($empUser);
        $this->get('/messages')->assertOk()->assertSee('请假申请已批准');
    }

    public function test_private_leave_types_hidden_from_employee(): void
    {
        [$empUser] = $this->makeEmployee('13455550002', '李四', 'employee');
        $cid = $this->company->id;

        // 启用婚假/产假（保持员工不可见）+ 年假（员工可见），验证按 visibility 过滤
        LeaveType::withoutGlobalScopes()->where('company_id', $cid)->whereIn('key', ['marriage', 'maternity'])
            ->update(['enabled' => true, 'employee_visible' => false]);
        LeaveType::withoutGlobalScopes()->where('company_id', $cid)->where('key', 'annual')
            ->update(['enabled' => true, 'employee_visible' => true]);

        // 情形A：总开关关——员工完全看不到假种
        \App\Models\CompanySetting::withoutGlobalScopes()->where('company_id', $cid)
            ->update(['leave_types_visible_to_employee' => false]);
        $this->signIn($empUser);
        $this->get('/leave')->assertOk()
            ->assertDontSee('leave_type_id', false)
            ->assertDontSee('婚假', false);

        // 情形B：总开关开——员工只见 employee_visible 的，婚丧产仍隐藏
        \App\Models\CompanySetting::withoutGlobalScopes()->where('company_id', $cid)
            ->update(['leave_types_visible_to_employee' => true]);
        $this->signIn($empUser);
        $this->get('/leave')->assertOk()
            ->assertSee('leave_type_id', false)
            ->assertSee('年假', false)->assertSee('事假', false)
            ->assertDontSee('婚假', false)->assertDontSee('产假', false);

        // 管理者始终可见全部启用的
        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->get('/leave')->assertOk()->assertSee('婚假', false)->assertSee('产假', false);
    }
}