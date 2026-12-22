<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\Role;

/**
 * 小程序端补齐能力回归：员工详情 / 成员考勤下钻 / 工资审批流 / 报销详情凭证。
 */
class ApiPayrollEmployeeTest extends TestCase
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
        $res = $this->postJson('/api/v1/login', ['phone' => $phone, 'password' => $pwd, 'client' => 'mp']);
        $res->assertOk()->assertJsonPath('code', 0);
        return $res->json('data.token');
    }

    private function bossToken(): string
    {
        return $this->tokenFor('13107632710', 'Hxy@2026');
    }

    /** 建一个普通员工（self 数据域），返回 [token, employee_id] */
    private function makeEmployee(string $phone = '13788880002'): array
    {
        $u = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '小张', 'phone' => $phone,
            'password' => 'emp123456', 'status' => 'active',
        ]);
        $role = Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first();
        $u->roles()->sync([$role->id => []]);
        $e = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $u->id, 'name' => '小张', 'phone' => $phone,
            'employee_no' => 'APY1', 'status' => 'onboarded', 'entry_date' => '2024-01-01', 'base_wage' => 4400,
        ]);
        return [$this->tokenFor($phone, 'emp123456'), $e->id];
    }

    public function test_boss_employee_detail_with_attendance(): void
    {
        $tok = $this->bossToken();
        $bossEmp = Employee::withoutGlobalScopes()->where('company_id', $this->company->id)->where('name', '老板')->first();
        $r = $this->withToken($tok)->getJson('/api/v1/employees/' . $bossEmp->id);
        $r->assertOk()->assertJsonPath('code', 0);
        $d = $r->json('data');
        $this->assertSame($bossEmp->id, $d['id']);
        foreach (['work', 'late', 'early', 'absent', 'leave'] as $k) {
            $this->assertArrayHasKey($k, $d['attendance']);
        }
        $this->assertIsArray($d['punches']);
        $this->assertIsArray($d['files']);
        $this->assertTrue($d['can_manage']);
        $this->assertContains($d['contract_text'], ['已签', '未签', '将到期', '超1月未签']);
    }

    public function test_self_scope_cannot_view_other_employee_detail(): void
    {
        [$tok] = $this->makeEmployee();
        $bossEmp = Employee::withoutGlobalScopes()->where('company_id', $this->company->id)->where('name', '老板')->first();
        $r = $this->withToken($tok)->getJson('/api/v1/employees/' . $bossEmp->id);
        $this->assertNotSame(0, $r->json('code'));
    }

    public function test_boss_member_attendance_drilldown(): void
    {
        $tok = $this->bossToken();
        $bossEmp = Employee::withoutGlobalScopes()->where('company_id', $this->company->id)->where('name', '老板')->first();
        $month = now()->format('Y-m');
        $r = $this->withToken($tok)->getJson('/api/v1/attendance/member?employee_id=' . $bossEmp->id . '&month=' . $month);
        $r->assertOk()->assertJsonPath('code', 0);
        $d = $r->json('data');
        $this->assertSame($bossEmp->id, $d['employee']['id']);
        $this->assertArrayHasKey('stat', $d);
        $this->assertIsArray($d['punches']);
        $this->assertIsArray($d['days']);
    }

    public function test_self_scope_cannot_view_member_attendance(): void
    {
        [$tok, $eid] = $this->makeEmployee();
        $r = $this->withToken($tok)->getJson('/api/v1/attendance/member?employee_id=' . $eid);
        $this->assertNotSame(0, $r->json('code'));
    }

    public function test_payroll_generate_confirm_pay_flow(): void
    {
        $tok = $this->bossToken();
        $this->makeEmployee('13788880003');

        $g = $this->withToken($tok)->postJson('/api/v1/payroll/generate', ['period' => '2026-10']);
        $g->assertOk()->assertJsonPath('code', 0);
        $runId = $g->json('data.id');
        $this->assertGreaterThan(0, $runId);

        $idx = $this->withToken($tok)->getJson('/api/v1/payroll');
        $idx->assertOk()->assertJsonPath('data.mode', 'manage');
        $this->assertCount(1, $idx->json('data.runs'));

        $s = $this->withToken($tok)->getJson('/api/v1/payroll/run/' . $runId);
        $s->assertOk()->assertJsonPath('data.run.status', 'draft');
        $this->assertTrue($s->json('data.can_confirm'));
        $this->assertCount(2, $s->json('data.items')); // 老板 + 小张
        $itemId = collect($s->json('data.items'))->firstWhere('employee_no', 'APY1')['id'];

        $c = $this->withToken($tok)->postJson('/api/v1/payroll/run/' . $runId . '/confirm');
        $c->assertOk()->assertJsonPath('code', 0);
        $s2 = $this->withToken($tok)->getJson('/api/v1/payroll/run/' . $runId);
        $this->assertSame('confirmed', $s2->json('data.run.status'));
        $this->assertTrue($s2->json('data.can_pay'));
        $this->assertFalse($s2->json('data.can_confirm'));

        $p = $this->withToken($tok)->postJson('/api/v1/payroll/item/' . $itemId . '/pay');
        $p->assertOk()->assertJsonPath('code', 0);
        $s3 = $this->withToken($tok)->getJson('/api/v1/payroll/run/' . $runId);
        $this->assertSame('paid', collect($s3->json('data.items'))->firstWhere('id', $itemId)['status']);
    }

    public function test_employee_sees_own_slips_only(): void
    {
        [$tok] = $this->makeEmployee('13788880004');
        $r = $this->withToken($tok)->getJson('/api/v1/payroll');
        $r->assertOk()->assertJsonPath('data.mode', 'mine');
        $this->assertIsArray($r->json('data.items'));
        // 普通员工不能核算
        $g = $this->withToken($tok)->postJson('/api/v1/payroll/generate', ['period' => '2026-10']);
        $this->assertNotSame(0, $g->json('code'));
    }

    public function test_expense_detail_returns_receipt_urls(): void
    {
        $tok = $this->bossToken();
        $urls = ['https://oa.fzant.com/storage/x1.jpg', 'https://oa.fzant.com/storage/x2.jpg'];
        $c = $this->withToken($tok)->postJson('/api/v1/expense', [
            'title' => '测试报销', 'category' => 'trip', 'reason' => '线下拜访',
            'items' => [['date' => '2026-11-01', 'category' => 'trip', 'amount' => 66.5, 'receipts' => $urls]],
        ]);
        $c->assertOk()->assertJsonPath('code', 0);
        $id = $c->json('data.id');
        $d = $this->withToken($tok)->getJson('/api/v1/expense/' . $id);
        $d->assertOk()->assertJsonPath('code', 0);
        $this->assertSame($urls, $d->json('data.items.0.receipts'));
    }

    public function test_overview_exposes_payroll_cap(): void
    {
        $boss = $this->bossToken();
        $this->assertTrue($this->withToken($boss)->getJson('/api/v1/me/overview')->json('data.caps.payroll'));
        [$etok] = $this->makeEmployee('13788880005');
        $this->assertFalse($this->withToken($etok)->getJson('/api/v1/me/overview')->json('data.caps.payroll'));
    }
}
