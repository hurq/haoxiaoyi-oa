<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Company;
use App\Models\User;

class ApiRegisterEmployeeTest extends TestCase
{
    use RefreshDatabase;

    protected function company(): Company
    {
        return Company::withoutGlobalScopes()->create([
            'name' => '员工API公司', 'code' => 'EAPI1', 'plan' => 'pro', 'status' => 'active', 'activated_at' => now(),
        ]);
    }

    private function provision(string $phone, string $pwd): array
    {
        $c = $this->company();
        $owner = app(\App\Services\CompanyProvisioner::class)->provision($c, ['phone' => $phone, 'name' => '老板', 'password' => $pwd]);
        $res = $this->postJson('/api/v1/login', ['phone' => $phone, 'password' => $pwd, 'client' => 'mp']);
        return [$c, $owner, $res->json('data.token')];
    }

    public function test_api_register_creates_company_and_token(): void
    {
        $r = $this->postJson('/api/v1/register', [
            'company_name' => '新公司A', 'owner_name' => '张三', 'phone' => '13800001234',
            'password' => 'abc12345', 'password2' => 'abc12345', 'agree' => 1,
        ]);
        $r->assertOk()->assertJsonPath('code', 0);
        $this->assertNotEmpty($r->json('data.token'));
        $cid = $r->json('data.company.id');
        $this->assertDatabaseHas('companies', ['id' => $cid, 'name' => '新公司A', 'plan' => 'pro']);
        $me = $this->withToken($r->json('data.token'))->getJson('/api/v1/me');
        $me->assertJsonPath('data.name', '张三');
        $this->assertTrue(in_array('owner', $me->json('data.roles'), true));
    }

    public function test_api_register_validation(): void
    {
        $this->postJson('/api/v1/register', ['company_name' => 'X', 'owner_name' => 'Y', 'phone' => '13800001111', 'password' => 'a123456', 'password2' => 'b123456', 'agree' => 1])
            ->assertStatus(422);
        $this->postJson('/api/v1/register', ['company_name' => 'X', 'owner_name' => 'Y', 'phone' => '13800001111', 'password' => 'a123456', 'password2' => 'a123456', 'agree' => 1])->assertOk();
        $this->postJson('/api/v1/register', ['company_name' => 'Z', 'owner_name' => 'W', 'phone' => '13800001111', 'password' => 'a123456', 'password2' => 'a123456', 'agree' => 1])
            ->assertStatus(422)->assertJsonPath('data.errors.phone.0', '该手机号已注册，请直接登录或换号');
    }

    public function test_api_invite_returns_code_and_url(): void
    {
        [$c, $owner, $tok] = $this->provision('13900001111', 'boss123456');
        $r = $this->withToken($tok)->getJson('/api/v1/invite');
        $r->assertOk()->assertJsonPath('data.code', 'EAPI1');
        $this->assertStringContainsString('/join/EAPI1', $r->json('data.url'));
    }

    public function test_api_employee_list_and_create(): void
    {
        [$c, $owner, $tok] = $this->provision('13900002222', 'boss123456');
        $list = $this->withToken($tok)->getJson('/api/v1/employees');
        $list->assertOk();
        $this->assertGreaterThanOrEqual(1, count($list->json('data')));

        $cr = $this->withToken($tok)->postJson('/api/v1/employees', [
            'name' => '李四', 'phone' => '13900008888', 'employee_no' => 'N002', 'entry_date' => '2026-01-01', 'position' => '销售', 'base_wage' => 5000,
        ]);
        $cr->assertOk()->assertJsonPath('code', 0);
        $eid = $cr->json('data.id');
        $this->assertDatabaseHas('employees', ['id' => $eid, 'company_id' => $c->id, 'name' => '李四', 'status' => 'onboarded']);
        $login = $this->postJson('/api/v1/login', ['phone' => '13900008888', 'password' => '008888', 'client' => 'mp']);
        $this->assertSame(0, $login->json('code'));
    }

    public function test_employee_dup_phone_and_no_permission(): void
    {
        [$c, $owner, $tok] = $this->provision('13900003333', 'boss123456');
        $this->withToken($tok)->postJson('/api/v1/employees', ['name' => 'A', 'phone' => '13900009999', 'employee_no' => 'N01', 'entry_date' => '2026-01-01'])->assertOk();
        $this->withToken($tok)->postJson('/api/v1/employees', ['name' => 'B', 'phone' => '13900009999', 'employee_no' => 'N02', 'entry_date' => '2026-01-01'])->assertJsonPath('code', 4091);

        $empToken = $this->postJson('/api/v1/login', ['phone' => '13900009999', 'password' => '009999', 'client' => 'mp'])->json('data.token');
        $this->withToken($empToken)->getJson('/api/v1/invite')->assertJsonPath('code', 4031);
        $this->withToken($empToken)->postJson('/api/v1/employees', ['name' => 'C', 'phone' => '13900007777', 'employee_no' => 'N03', 'entry_date' => '2026-01-01'])->assertJsonPath('code', 4031);
    }

    public function test_overview_exposes_employee_caps(): void
    {
        [$c, $owner, $tok] = $this->provision('13900004444', 'boss123456');
        $ov = $this->withToken($tok)->getJson('/api/v1/me/overview');
        $ov->assertOk();
        $this->assertTrue($ov->json('data.caps.employee_view'));
        $this->assertTrue($ov->json('data.caps.employee_manage'));
    }
}
