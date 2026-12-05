<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\Employee;
use App\Models\ExpenseClaim;

class ApiOaExtTest extends TestCase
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

    private function empToken(): string
    {
        // 建一个普通员工并登录
        $u = \App\Models\User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '测试员', 'phone' => '13799990001',
            'password' => 'emp123456', 'status' => 'active',
        ]);
        $u->roles()->sync([\App\Models\Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first()->id => []]);
        Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $u->id, 'name' => '测试员', 'phone' => '13799990001',
            'employee_no' => 'APIX1', 'status' => 'onboarded', 'entry_date' => '2024-01-01',
        ]);
        return $this->tokenFor('13799990001', 'emp123456');
    }

    private function bossToken(): string
    {
        return $this->tokenFor('13107632710', 'Hxy@2026');
    }

    public function test_overview_returns_caps_and_pending(): void
    {
        $tok = $this->bossToken();
        $r = $this->withToken($tok)->getJson('/api/v1/me/overview');
        $r->assertOk()->assertJsonPath('code', 0);
        $this->assertArrayHasKey('caps', $r->json('data'));
        $this->assertArrayHasKey('pending', $r->json('data'));
        $this->assertTrue($r->json('data.caps.approve'));
    }

    public function test_overtime_apply_and_list(): void
    {
        $tok = $this->empToken();
        $a = $this->withToken($tok)->postJson('/api/v1/overtime', [
            'work_date' => '2026-11-30', 'start_time' => '19:00', 'end_time' => '21:00', 'reason' => '赶上线',
        ]);
        $a->assertOk()->assertJsonPath('data.hours', '2.00');
        $list = $this->withToken($tok)->getJson('/api/v1/overtime');
        $list->assertOk();
        $this->assertCount(1, $list->json('data'));
    }

    public function test_patch_apply_and_list(): void
    {
        $tok = $this->empToken();
        $this->withToken($tok)->postJson('/api/v1/patches', [
            'work_date' => '2026-11-29', 'type' => 'in', 'time' => '09:00', 'reason' => '忘打卡',
        ])->assertOk();
        $list = $this->withToken($tok)->getJson('/api/v1/patches');
        $list->assertOk();
        $this->assertCount(1, $list->json('data'));
    }

    public function test_expense_flow_employee(): void
    {
        $tok = $this->empToken();
        $cats = $this->withToken($tok)->getJson('/api/v1/expense/categories');
        $cats->assertOk();
        $this->assertArrayHasKey('trip', $cats->json('data.categories'));

        $c = $this->withToken($tok)->postJson('/api/v1/expense', [
            'title' => '出差报销', 'category' => 'trip', 'reason' => '上海客户',
            'items' => [['date' => '2026-11-30', 'category' => 'travel', 'amount' => 320.5, 'remark' => '机票'],
                        ['date' => '2026-11-30', 'category' => 'meal', 'amount' => 88, 'remark' => '餐']],
        ]);
        $c->assertOk()->assertJsonPath('data.total_amount', 408.5);
        $id = $c->json('data.id');

        $show = $this->withToken($tok)->getJson('/api/v1/expense/' . $id);
        $show->assertOk()->assertJsonPath('data.status', 'pending');
        $this->assertCount(2, $show->json('data.items'));

        // 员工看不到待审批队列
        $this->withToken($tok)->getJson('/api/v1/expense?scope=pending')->assertOk()->assertJsonPath('code', 4031);

        // 撤销
        $this->withToken($tok)->postJson('/api/v1/expense/' . $id . '/cancel')->assertOk();
        $this->assertSame('canceled', ExpenseClaim::withoutGlobalScopes()->find($id)->status);
    }

    public function test_approve_and_pay_flow_boss(): void
    {
        $etok = $this->empToken();
        $c = $this->withToken($etok)->postJson('/api/v1/expense', [
            'title' => '办公用品', 'category' => 'office',
            'items' => [['date' => '2026-11-30', 'category' => 'office', 'amount' => 150]],
        ])->json('data.id');

        $b = $this->bossToken();
        $pend = $this->withToken($b)->getJson('/api/v1/expense?scope=pending');
        $pend->assertOk();
        $this->assertCount(1, $pend->json('data'));

        $this->withToken($b)->postJson('/api/v1/expense/' . $c . '/approve', ['remark' => '同意'])->assertOk();
        $this->assertSame('approved', ExpenseClaim::withoutGlobalScopes()->find($c)->status);

        $payable = $this->withToken($b)->getJson('/api/v1/expense?scope=payable');
        $payable->assertOk();
        $this->assertCount(1, $payable->json('data'));

        $this->withToken($b)->postJson('/api/v1/expense/' . $c . '/pay', ['payment_method' => 'bank'])->assertOk();
        $this->assertSame('paid', ExpenseClaim::withoutGlobalScopes()->find($c)->status);

        // 待付款统计
        $st = $this->withToken($b)->getJson('/api/v1/expense/stats/month?month=' . date('Y-m'));
        $st->assertOk();
        $this->assertGreaterThanOrEqual(1, $st->json('data.count'));
    }

    public function test_approvals_pending_and_leave_approve(): void
    {
        $etok = $this->empToken();
        $leave = $this->withToken($etok)->postJson('/api/v1/leaves', [
            'start_date' => '2026-12-01', 'end_date' => '2026-12-01', 'reason' => '事假',
        ])->json('data.id');

        $b = $this->bossToken();
        $ap = $this->withToken($b)->getJson('/api/v1/approvals/pending');
        $ap->assertOk();
        $this->assertCount(1, $ap->json('data.leave'));

        $this->withToken($b)->postJson('/api/v1/leaves/' . $leave . '/approve')->assertOk();

        // 再次审批 → 已处理
        $this->withToken($b)->postJson('/api/v1/leaves/' . $leave . '/approve')->assertJsonPath('code', 4006);
    }

    public function test_team_attendance_and_permission(): void
    {
        $b = $this->bossToken();
        $r = $this->withToken($b)->getJson('/api/v1/attendance/team?date=' . date('Y-m-d'));
        $r->assertOk();
        $this->assertArrayHasKey('items', $r->json('data'));

        // 普通员工（self 范围）无团队查看
        $etok = $this->empToken();
        $f = $this->withToken($etok)->getJson('/api/v1/attendance/team');
        $this->assertTrue(in_array($f->json('code'), [4031, 4032], true) || $f->status() === 403);
    }

    public function test_employee_cannot_approve_or_pay(): void
    {
        $etok = $this->empToken();
        $this->withToken($etok)->getJson('/api/v1/approvals/pending')->assertJsonPath('code', 4031);
        $this->withToken($etok)->getJson('/api/v1/expense?scope=payable')->assertJsonPath('code', 4031);
    }

    public function test_punch_accepts_mood_and_overview_week(): void
    {
        $b = $this->bossToken();
        $r = $this->withToken($b)->postJson('/api/v1/attendance/punch', [
            'type' => 'in', 'lat' => 26.0932069, 'lng' => 119.3375973, 'source' => 'normal', 'mood' => 1,
        ]);
        $r->assertOk()->assertJsonPath('code', 0);
        $ov = $this->withToken($b)->getJson('/api/v1/me/overview')->assertOk()->json('data');
        $this->assertSame(1, $ov['today']['mood']);
        $this->assertCount(7, $ov['week']);
        $this->assertCount(7, $ov['moods']);
        $month = $this->withToken($b)->getJson('/api/v1/attendance/month?month=' . date('Y-m'))->assertOk()->json('data');
        $today = collect($month['items'])->firstWhere('date', date('Y-m-d'));
        $this->assertSame(1, $today['mood'] ?? null);
    }

    public function test_message_detail_marks_read(): void
    {
        $b = $this->bossToken();
        \App\Models\Notification::create([
            'company_id' => Company::first()->id, 'user_id' => \App\Models\User::where('phone', '13107632710')->value('id'),
            'type' => 'test', 'title' => '测试标题', 'body' => '测试内容一二三', 'link' => '/leave', 'is_read' => 0,
        ]);
        $list = $this->withToken($b)->getJson('/api/v1/messages')->assertOk()->json('data');
        $this->assertNotEmpty($list);
        $id = collect($list)->firstWhere('title', '测试标题')['id'];
        $d = $this->withToken($b)->getJson('/api/v1/messages/' . $id)->assertOk()->assertJsonPath('code', 0)->json('data');
        $this->assertSame('测试标题', $d['title']);
        $again = $this->withToken($b)->getJson('/api/v1/messages')->assertOk()->json('data');
        $this->assertEquals(1, collect($again)->firstWhere('id', $id)['is_read']);
        $this->withToken($b)->getJson('/api/v1/messages/987654')->assertOk()->assertJsonPath('code', 4004);
    }
}
