<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\Permission;
use App\Models\Employee;

class PlatformFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function login(string $phone, string $password): void
    {
        $u = User::withoutGlobalScopes()->where('phone', $phone)->first();
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id]);
    }

    public function test_super_admin_sees_platform_and_can_open_account(): void
    {
        $this->login('13000000000', 'Admin@12345');
        $this->get('/platform')->assertOk()->assertSee('福州好小蚁科技有限公司');

        $res = $this->post('/platform', [
            'name' => '测试客户公司', 'code' => 'TESTCODE001', 'plan' => 'standard',
            'owner_phone' => '13966660001', 'owner_name' => '客户老板', 'owner_password' => 'Test@1234',
        ]);
        $res->assertRedirect(route('platform.index'));

        $c = Company::withoutGlobalScopes()->where('code', 'TESTCODE001')->first();
        $this->assertNotNull($c);
        // 完整初始化
        $this->assertTrue(CompanySetting::withoutGlobalScopes()->where('company_id', $c->id)->exists());
        $this->assertTrue(Role::withoutGlobalScopes()->where('company_id', $c->id)->where('slug', 'owner')->exists());
        $this->assertTrue(Employee::withoutGlobalScopes()->where('company_id', $c->id)->where('phone', '13966660001')->exists());

        // 新公司老板可用手机号+密码登录
        $this->post('/logout');
        $this->post('/login', ['phone' => '13966660001', 'password' => 'Test@1234'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_super_admin_switch_company_context(): void
    {
        $this->login('13000000000', 'Admin@12345');
        $c = Company::withoutGlobalScopes()->first();

        $this->post('/platform/switch/' . $c->id)->assertRedirect(route('dashboard'));
        $this->assertEquals($c->id, session('current_company_id'));

        // 关键回归：超管 company_id=0 与会话公司(1)不同，作用域不得把守卫判成游客
        $this->get('/dashboard')->assertOk();
        $this->get('/settings')->assertOk();
        $this->get('/payroll')->assertOk();

        $this->post('/platform/exit')->assertRedirect(route('platform.index'));
        $this->assertEquals(0, (int) session('current_company_id'));
        $this->get('/platform')->assertOk();
    }

    public function test_super_admin_without_company_cannot_save_settings(): void
    {
        $this->login('13000000000', 'Admin@12345');
        $this->session(['current_company_id' => 0]);
        $this->followingRedirects()->post('/settings', ['geo_lat' => 1, 'geo_lng' => 2, 'geo_radius_m' => 100,
            'day_work_hours' => 7.5, 'lunch_break_minutes' => 90, 'week_work_hours' => 40,
            'flex_earliest_start' => '07:00', 'flex_latest_start' => '10:00',
            'flex_earliest_leave' => '15:30', 'flex_latest_leave' => '19:30'])
            ->assertOk()->assertSee('请先在「平台」进入某家公司');
    }

    public function test_owner_can_update_settings(): void
    {
        $this->login('13107632710', 'Hxy@2026');
        $res = $this->post('/settings', [
            'company_name_on_attendance' => '好小蚁',
            'geo_lat' => 26.0861, 'geo_lng' => 119.3228, 'geo_radius_m' => 120,
            'allow_outdoor_punch' => 1, 'max_late_minutes' => 10,
            'day_work_hours' => 7.5, 'lunch_break_minutes' => 90, 'week_work_hours' => 40,
            'flex_earliest_start' => '07:30', 'flex_latest_start' => '09:30',
            'flex_earliest_leave' => '16:00', 'flex_latest_leave' => '18:30',
            'big_small_week_start' => '2026-11-02', 'big_week_single_rest' => 1,
            'contract_warn_days' => 30, 'min_wage' => 2030,
            'si_base_min' => 4420, 'si_base_max' => 22095,
            'si' => ['pension' => ['company' => 16, 'personal' => 8]],
        ]);
        $res->assertRedirect();

        $s = CompanySetting::withoutGlobalScopes()->first();
        $this->assertSame(120, (int) $s->geo_radius_m);
        $this->assertSame('07:30:00', (string) $s->flex_earliest_start);
        $this->assertEqualsWithDelta(0.16, (float) $s->social_insurance_rates['pension']['company'], 0.0001);
    }

    public function test_owner_can_update_role_permissions(): void
    {
        $this->login('13107632710', 'Hxy@2026');
        $finance = Role::withoutGlobalScopes()->where('slug', 'finance')->first();
        $leaveId = Permission::withoutGlobalScopes()->where('slug', 'leave.approve')->value('id');

        // 现构建整个矩阵（finance 当前权限 + 新增 leave.approve）
        $roles = Role::withoutGlobalScopes()->get();
        $matrix = [];
        foreach ($roles as $r) {
            $matrix[$r->id] = $r->permissions->pluck('id')->all();
        }
        $matrix[$finance->id][] = $leaveId;

        $this->post('/roles/update', ['perms' => $matrix])->assertRedirect();
        $finance->refresh();
        $this->assertTrue($finance->permissions->contains('id', $leaveId));
    }
}