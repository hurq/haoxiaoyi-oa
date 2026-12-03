<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\PunchLocation;
use App\Models\PunchRecord;
use App\Models\CompanySetting;
use App\Services\CompanyProvisioner;
use App\Services\AttendanceService;
use Illuminate\Support\Facades\Hash;

class PunchLocationTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Employee $emp;
    private AttendanceService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::withoutGlobalScopes()->create([
            'name' => '点位测试公司', 'code' => 'PL001', 'plan' => 'pro', 'status' => 'active', 'activated_at' => now(),
        ]);
        $owner = app(CompanyProvisioner::class)->provision($this->company, [
            'phone' => '13600001111', 'name' => '老板', 'password' => 'Boss@12345',
        ]);
        $u = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '小李', 'phone' => '13600002222',
            'password' => Hash::make('x123456'), 'status' => 'active',
        ]);
        $role = \App\Models\Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first();
        $u->roles()->sync([$role->id]);
        $this->emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $u->id, 'employee_no' => 'E001',
            'name' => '小李', 'phone' => '13600002222', 'entry_date' => now()->toDateString(), 'status' => 'onboarded',
        ]);
        session(['current_company_id' => $this->company->id]);
        $this->svc = app(AttendanceService::class);
    }

    public function test_default_single_point_when_multi_disabled(): void
    {
        // 默认坐标 (26.0932069,119.3375973) 半径 160
        $ok = $this->svc->punch($this->emp, 'in', 26.0933, 119.3376, 'normal');
        $this->assertTrue($ok['ok']);
        $this->assertNull($ok['record']->punch_location_id);

        $far = $this->svc->punch($this->emp, 'in', 26.2000, 119.3376, 'normal');
        $this->assertFalse($far['ok']);
        $this->assertSame('rejected', $far['record']->status);
    }

    public function test_bound_employee_uses_own_point_not_company_default(): void
    {
        $this->setMulti(true);
        $a = PunchLocation::create(['company_id' => $this->company->id, 'name' => '软件园', 'lat' => 26.1000, 'lng' => 119.3400, 'radius_m' => 120, 'enabled' => true]);
        $this->emp->punchLocations()->sync([$a->id]);

        // 在 A 点附近打卡（距默认坐标约 780 米，本应越界），因绑定 A → 成功
        $ok = $this->svc->punch($this->emp, 'in', 26.1002, 119.3401, 'normal');
        $this->assertTrue($ok['ok']);
        $this->assertSame($a->id, $ok['record']->punch_location_id);

        // 在公司默认坐标附近打卡（未绑定该点，距 A 约 780 米）→ 越界
        $bad = $this->svc->punch($this->emp, 'in', 26.0933, 119.3376, 'normal');
        $this->assertFalse($bad['ok']);
    }

    public function test_unbound_employee_falls_back_to_default_when_multi_enabled(): void
    {
        $this->setMulti(true);
        PunchLocation::create(['company_id' => $this->company->id, 'name' => '软件园', 'lat' => 26.1000, 'lng' => 119.3400, 'radius_m' => 120, 'enabled' => true]);
        // 小李未绑定 → 回退默认坐标
        $ok = $this->svc->punch($this->emp, 'in', 26.0933, 119.3376, 'normal');
        $this->assertTrue($ok['ok']);
        $this->assertNull($ok['record']->punch_location_id);
    }

    public function test_disabled_location_is_ignored(): void
    {
        $this->setMulti(true);
        $a = PunchLocation::create(['company_id' => $this->company->id, 'name' => '停用点', 'lat' => 26.1000, 'lng' => 119.3400, 'radius_m' => 120, 'enabled' => false]);
        $this->emp->punchLocations()->sync([$a->id]); // 绑定了但点位停用 → 视为无绑定，回退默认
        $targets = $this->svc->punchTargets($this->emp);
        $this->assertNull($targets[0]['id']);
    }

    public function test_assign_page_saves_bindings(): void
    {
        $owner = User::withoutGlobalScopes()->where('phone', '13600001111')->first();
        $this->be($owner);
        $a = PunchLocation::create(['company_id' => $this->company->id, 'name' => '点A', 'lat' => 26.10, 'lng' => 119.34, 'radius_m' => 100, 'enabled' => true]);
        $b = PunchLocation::create(['company_id' => $this->company->id, 'name' => '点B', 'lat' => 26.11, 'lng' => 119.35, 'radius_m' => 100, 'enabled' => true]);

        $this->get('/punch-locations')->assertOk()->assertSee('点A');
        $this->get('/punch-locations/assign')->assertOk()->assertSee('小李');
        $this->post('/punch-locations/assign', ['bindings' => [$this->emp->id => [$a->id, $b->id]]])->assertRedirect();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $this->emp->fresh()->punchLocations()->pluck('punch_locations.id')->all());
    }

    public function test_employee_without_manage_permission_cannot_open_locations(): void
    {
        $empUser = $this->emp->user;
        $this->be($empUser);
        $this->get('/punch-locations')->assertForbidden();
    }

    public function test_location_crud_and_radius_validation(): void
    {
        $owner = User::withoutGlobalScopes()->where('phone', '13600001111')->first();
        $this->be($owner);
        $this->post('/punch-locations', ['name' => '新点', 'lat' => 26.1, 'lng' => 119.34, 'radius_m' => 300])
            ->assertRedirect();
        $this->assertDatabaseHas('punch_locations', ['company_id' => $this->company->id, 'name' => '新点', 'radius_m' => 300]);

        // 半径越界校验
        $this->post('/punch-locations', ['name' => 'X', 'lat' => 26.1, 'lng' => 119.34, 'radius_m' => 99999])
            ->assertSessionHasErrors('radius_m');
    }

    private function setMulti(bool $on): void
    {
        CompanySetting::withoutGlobalScopes()->where('company_id', $this->company->id)->update(['punch_multi_enabled' => $on]);
    }
}
