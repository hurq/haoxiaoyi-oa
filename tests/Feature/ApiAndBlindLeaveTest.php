<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Role;
use App\Models\LeaveType;
use App\Models\LeaveRequest;

class ApiAndBlindLeaveTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected CompanySetting $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
        $this->settings = CompanySetting::withoutGlobalScopes()->where('company_id', $this->company->id)->first();
    }

    private function apiUser(): array
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '张工', 'phone' => '13711110001', 'password' => 'p@ssw0rd', 'status' => 'active',
        ]);
        $user->roles()->sync([Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first()->id => []]);
        $emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => '张工', 'phone' => '13711110001',
            'employee_no' => 'A0001', 'status' => 'onboarded', 'entry_date' => '2020-01-01',
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        return [$user, $emp];
    }

    private function login(): string
    {
        $res = $this->postJson('/api/v1/login', ['phone' => '13711110001', 'password' => 'p@ssw0rd', 'client' => 'mp']);
        $res->assertOk()->assertJsonPath('code', 0);
        return $res->json('data.token');
    }

    public function test_api_login_returns_token_and_me(): void
    {
        $this->apiUser();
        $token = $this->login();
        $this->assertNotEmpty($token);

        $me = $this->withToken($token)->getJson('/api/v1/me');
        $me->assertOk()->assertJsonPath('data.name', '张工')
            ->assertJsonPath('data.employee.employee_no', 'A0001')
            ->assertJsonStructure(['code', 'msg', 'data' => ['permissions', 'data_scope', 'employee']]);
    }

    public function test_api_requires_auth(): void
    {
        $this->getJson('/api/v1/me')->assertStatus(401);
        $this->withToken('bad-token')->getJson('/api/v1/me')->assertStatus(401)->assertJsonPath('code', 401);
    }

    public function test_api_punch_and_today(): void
    {
        $this->apiUser();
        $token = $this->login();
        // 公司坐标打卡
        $r = $this->withToken($token)->postJson('/api/v1/attendance/punch', [
            'type' => 'in', 'lat' => (float)$this->settings->geo_lat, 'lng' => (float)$this->settings->geo_lng,
        ]);
        $r->assertOk()->assertJsonPath('code', 0);

        $today = $this->withToken($token)->getJson('/api/v1/attendance/today');
        $today->assertOk()->assertJsonPath('code', 0);
        $this->assertNotEmpty($today->json('data.punches'));
    }

    public function test_api_blind_leave_apply(): void
    {
        $this->apiUser();
        $token = $this->login();
        $r = $this->withToken($token)->postJson('/api/v1/leaves', [
            'start_date' => '2026-11-30', 'end_date' => '2026-11-30', 'reason' => '家中有事',
        ]);
        $r->assertOk()->assertJsonPath('code', 0);
        $id = $r->json('data.id');
        $this->assertNull(LeaveRequest::withoutGlobalScopes()->find($id)->leave_type_id);

        $list = $this->withToken($token)->getJson('/api/v1/leaves');
        $list->assertOk();
        $this->assertCount(1, $list->json('data'));
    }

    public function test_blind_leave_ui_hides_types_for_employee(): void
    {
        // 总开关关闭（默认）
        $this->settings->update(['leave_types_visible_to_employee' => false]);
        $this->assertDatabaseHas('company_settings', ['company_id' => $this->company->id, 'leave_types_visible_to_employee' => 0]);

        [$user, $emp] = $this->apiUser();
        $this->be($user);
        $this->session(['current_company_id' => $this->company->id]);

        $res = $this->get('/leave');
        $res->assertOk()
            ->assertSee('提交请假申请')
            ->assertDontSee('假期额度', false)
            ->assertDontSee('leave_type_id', false)
            ->assertDontSee('年假', false)
            ->assertDontSee('病假', false);
    }

    public function test_master_toggle_shows_types(): void
    {
        // 打开总开关（本用例测的就是"开启后员工可见 employee_visible 假种"）
        $this->settings->update(['leave_types_visible_to_employee' => true]);
        // 启用年假以验证可见集合（默认只启用 事假/病假/其他）
        LeaveType::withoutGlobalScopes()->where('company_id', $this->company->id)
            ->where('key', 'annual')->update(['enabled' => true, 'employee_visible' => true]);
        [$user, $emp] = $this->apiUser();
        $this->be($user);
        $this->session(['current_company_id' => $this->company->id]);
        $this->get('/leave')->assertOk()->assertSee('年假', false)->assertSee('事假', false);
    }

    public function test_approver_always_sees_types_and_can_classify(): void
    {
        $boss = User::withoutGlobalScopes()->where('phone', '13107632710')->first();
        $this->be($boss);
        $this->session(['current_company_id' => $this->company->id]);

        $this->get('/leave')->assertOk()->assertSee('事假', false);

        // 员工盲提交的请假，审批页可指定假种后批准
        [, $emp] = $this->apiUser();
        $personal = LeaveType::withoutGlobalScopes()->where('key', 'personal')->first();
        $leave = LeaveRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'leave_type_id' => null,
            'start_date' => '2026-11-26', 'end_date' => '2026-11-26', 'days' => 1, 'reason' => '私事', 'status' => 'pending',
        ]);
        $this->post('/leave/' . $leave->id . '/approve', ['leave_type_id' => $personal->id])->assertRedirect();
        $leave->refresh();
        $this->assertSame('approved', $leave->status);
        $this->assertEquals($personal->id, $leave->leave_type_id);
    }

    public function test_half_day_leave(): void
    {
        $this->apiUser();
        $token = $this->login();
        // 单日半天
        $r = $this->withToken($token)->postJson('/api/v1/leaves', [
            'start_date' => '2026-12-03', 'end_date' => '2026-12-03', 'reason' => '半天私事', 'half_day' => true,
        ]);
        $r->assertOk()->assertJsonPath('data.days', 0.5);
        $id = $r->json('data.id');
        $this->assertTrue((bool) LeaveRequest::withoutGlobalScopes()->find($id)->half_day);

        // 跨天选半天 → 拒绝
        $bad = $this->withToken($token)->postJson('/api/v1/leaves', [
            'start_date' => '2026-12-03', 'end_date' => '2026-12-05', 'reason' => '错', 'half_day' => true,
        ]);
        $bad->assertOk()->assertJsonPath('code', 4006);
    }
}