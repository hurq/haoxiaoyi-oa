<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\Role;

class ApiEmployeeActionsTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
    }

    private function tokenFor(string $phone, string $pwd): string
    {
        $r = $this->postJson('/api/v1/login', ['phone' => $phone, 'password' => $pwd, 'client' => 'mp']);
        $r->assertOk()->assertJsonPath('code', 0);
        return $r->json('data.token');
    }

    private function boss(): string { return $this->tokenFor('13107632710', 'Hxy@2026'); }

    private function makeEmp(string $phone, string $empNo, string $employment = 'probation'): array
    {
        $u = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '职员' . $empNo, 'phone' => $phone,
            'password' => 'keep123456', 'status' => 'active',
        ]);
        $role = Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first();
        $u->roles()->sync([$role->id => []]);
        $e = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $u->id, 'name' => '职员' . $empNo, 'phone' => $phone,
            'employee_no' => $empNo, 'status' => 'onboarded', 'entry_date' => '2024-01-01',
            'employment_type' => $employment, 'base_wage' => 4400,
        ]);
        return [$u->id, $e->id];
    }

    public function test_boss_regularize_transfer_resign(): void
    {
        $tok = $this->boss();
        $dept = Department::withoutGlobalScopes()->create(['company_id' => $this->company->id, 'name' => '技术部']);
        [, $eid] = $this->makeEmp('13766660001', 'ACT1', 'probation');

        // 详情带 options
        $d = $this->withToken($tok)->getJson('/api/v1/employees/' . $eid);
        $d->assertOk()->assertJsonPath('data.can_manage', true);
        $this->assertNotEmpty($d->json('data.options.departments'));
        $this->assertNotEmpty($d->json('data.options.managers'));

        // 转正
        $rg = $this->withToken($tok)->postJson('/api/v1/employees/' . $eid . '/regularize', ['date' => '2025-04-01']);
        $rg->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('full_time', Employee::find($eid)->employment_type);

        // 调部门
        $tf = $this->withToken($tok)->postJson('/api/v1/employees/' . $eid . '/transfer', ['department_id' => $dept->id]);
        $tf->assertOk();
        $this->assertSame($dept->id, Employee::find($eid)->department_id);

        // 离职 -> 账户关闭
        $rs = $this->withToken($tok)->postJson('/api/v1/employees/' . $eid . '/resign', ['date' => '2025-12-01']);
        $rs->assertOk()->assertJsonPath('code', 0);
        $emp = Employee::find($eid);
        $this->assertSame('resigned', $emp->status);
        $this->assertSame('disabled', User::withoutGlobalScopes()->find($emp->user_id)->status);
    }

    public function test_reset_password_then_login_with_default(): void
    {
        $tok = $this->boss();
        [$uid, $eid] = $this->makeEmp('13766660002', 'ACT2');
        $r = $this->withToken($tok)->postJson('/api/v1/employees/' . $eid . '/reset-password');
        $r->assertOk()->assertJsonPath('code', 0);
        // 默认密码 = 手机号后6位
        $newTok = $this->tokenFor('13766660002', substr('13766660002', -6));
        $this->assertNotEmpty($newTok);
    }

    public function test_regular_employee_cannot_write(): void
    {
        [, $targetEid] = $this->makeEmp('13766660003', 'ACT3');
        // 普通员工 token（self 范围）
        $u = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '路人', 'phone' => '13766660009',
            'password' => 'pwd123456', 'status' => 'active',
        ]);
        $role = Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first();
        $u->roles()->sync([$role->id => []]);
        Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $u->id, 'name' => '路人', 'phone' => '13766660009',
            'employee_no' => 'ACT9', 'status' => 'onboarded', 'entry_date' => '2024-01-01',
        ]);
        $etok = $this->tokenFor('13766660009', 'pwd123456');
        foreach (['regularize', 'transfer', 'resign', 'reset-password'] as $act) {
            $resp = $this->withToken($etok)->postJson('/api/v1/employees/' . $targetEid . '/' . $act);
            $this->assertNotSame(0, $resp->json('code'), "action $act should be denied");
        }
    }

    public function test_transfer_invalid_department_rejected(): void
    {
        $tok = $this->boss();
        [, $eid] = $this->makeEmp('13766660004', 'ACT4');
        $r = $this->withToken($tok)->postJson('/api/v1/employees/' . $eid . '/transfer', ['department_id' => 99999]);
        $this->assertNotSame(0, $r->json('code'));
    }
}
