<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\ExpenseClaim;
use App\Services\CompanyProvisioner;
use Illuminate\Support\Facades\Hash;

class ExpenseFlowTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::withoutGlobalScopes()->create([
            'name' => '报销测试公司', 'code' => 'EXP001', 'plan' => 'pro', 'status' => 'active', 'activated_at' => now(),
        ]);
        $this->owner = app(CompanyProvisioner::class)->provision($this->company, [
            'phone' => '13500001111', 'name' => '老板', 'password' => 'Boss@12345',
        ]);
        // 一名普通员工
        $empUser = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '小李', 'phone' => '13500002222',
            'password' => Hash::make('emp123456'), 'status' => 'active',
        ]);
        $empRole = \App\Models\Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first();
        $empUser->roles()->sync([$empRole->id]);
        Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $empUser->id, 'employee_no' => 'E002',
            'name' => '小李', 'phone' => '13500002222', 'entry_date' => now()->toDateString(),
            'status' => 'onboarded', 'employment_type' => 'full_time',
        ]);
        \App\Models\SalaryStructure::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => Employee::withoutGlobalScopes()->where('phone', '13500002222')->value('id'),
            'base_wage' => 5000, 'attendance_bonus' => 100, 'post_allowance' => 0, 'special_deduction_monthly' => 0,
        ]);
    }

    private function beAs(User $u): void
    {
        $this->be($u);
        session(['current_company_id' => $this->company->id]);
    }

    private function newClaim(): array
    {
        return [
            'title' => '杭州客户拜访', 'category' => 'trip', 'reason' => '项目交付',
            'items' => [
                ['date' => now()->toDateString(), 'category' => 'travel', 'amount' => 152.5, 'remark' => '高铁票', 'receipts' => '/storage/media/ticket.jpg'],
                ['date' => now()->toDateString(), 'category' => 'meal', 'amount' => 88, 'remark' => '工作餐'],
            ],
        ];
    }

    public function test_employee_can_submit_claim_with_items_and_total(): void
    {
        $empUser = User::withoutGlobalScopes()->where('phone', '13500002222')->first();
        $this->beAs($empUser);
        $this->post('/expense', $this->newClaim())->assertRedirect();
        $claim = ExpenseClaim::where('company_id', $this->company->id)->first();
        $this->assertNotNull($claim);
        $this->assertSame('240.50', (string) $claim->total_amount);
        $this->assertSame(2, $claim->items()->count());
        $this->assertMatchesRegularExpression('/^BX\d{8}\d{3}$/', $claim->bill_no);
        $this->assertSame('pending', $claim->status);
        // 凭证入库
        $this->assertSame(['/storage/media/ticket.jpg'], $claim->items->first()->receipts);
        // 通知老板审批
        $this->assertDatabaseHas('notifications', ['company_id' => $this->company->id, 'type' => 'expense_pending', 'audience_role' => 'owner']);
    }

    public function test_owner_approves_then_finance_pays_and_applicant_notified(): void
    {
        $empUser = User::withoutGlobalScopes()->where('phone', '13500002222')->first();
        $this->beAs($empUser);
        $this->post('/expense', $this->newClaim());
        $claim = ExpenseClaim::first();

        // 老板审批通过
        $this->beAs($this->owner);
        $this->post('/expense/' . $claim->id . '/approve', ['remark' => '属实'])->assertRedirect();
        $this->assertSame('approved', $claim->fresh()->status);

        // 财务打款
        $finUser = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '财务', 'phone' => '13500003333',
            'password' => Hash::make('fin123456'), 'status' => 'active',
        ]);
        $finRole = \App\Models\Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'finance')->first();
        $finUser->roles()->sync([$finRole->id]);
        Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $finUser->id, 'employee_no' => 'E003',
            'name' => '财务', 'phone' => '13500003333', 'entry_date' => now()->toDateString(), 'status' => 'onboarded',
        ]);
        $this->beAs($finUser);
        $this->post('/expense/' . $claim->id . '/pay', ['payment_method' => 'bank', 'voucher' => '/storage/media/pay.jpg'])
            ->assertRedirect();
        $fresh = $claim->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertSame('/storage/media/pay.jpg', $fresh->payment_voucher);
        // 申请人收到已支付通知
        $this->assertDatabaseHas('notifications', ['company_id' => $this->company->id, 'type' => 'expense_paid', 'user_id' => $empUser->id]);
        // 操作日志
        $this->assertDatabaseHas('audit_logs', ['company_id' => $this->company->id, 'action' => 'expense.pay']);
    }

    public function test_reject_flow_and_cancel(): void
    {
        $empUser = User::withoutGlobalScopes()->where('phone', '13500002222')->first();
        $this->beAs($empUser);
        $this->post('/expense', $this->newClaim());
        $claim = ExpenseClaim::first();
        $this->beAs($this->owner);
        $this->post('/expense/' . $claim->id . '/reject', ['remark' => '发票缺失'])->assertRedirect();
        $this->assertSame('rejected', $claim->fresh()->status);

        // 新的单子可撤销
        $this->beAs($empUser);
        $this->post('/expense', $this->newClaim());
        $c2 = ExpenseClaim::orderByDesc('id')->first();
        $this->post('/expense/' . $c2->id . '/cancel')->assertRedirect();
        $this->assertSame('canceled', $c2->fresh()->status);
    }

    public function test_visibility_and_permission_boundaries(): void
    {
        // 员工A提交
        $a = User::withoutGlobalScopes()->where('phone', '13500002222')->first();
        $this->beAs($a);
        $this->post('/expense', $this->newClaim());
        $claim = ExpenseClaim::first();

        // 员工B（同公司，self 数据范围）看不到 A 的单子
        $b = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '小王', 'phone' => '13500004444',
            'password' => Hash::make('x123456'), 'status' => 'active',
        ]);
        $empRole = \App\Models\Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first();
        $b->roles()->sync([$empRole->id]);
        Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $b->id, 'employee_no' => 'E004',
            'name' => '小王', 'phone' => '13500004444', 'entry_date' => now()->toDateString(), 'status' => 'onboarded',
        ]);
        $this->beAs($b);
        $this->get('/expense/' . $claim->id)->assertForbidden();

        // 老板（company 数据范围）可以看到
        $this->beAs($this->owner);
        $this->get('/expense/' . $claim->id)->assertOk();

        // 审批按钮：员工无审批权限，直接调接口 403
        $this->beAs($b);
        $this->post('/expense/' . $claim->id . '/approve')->assertForbidden();
    }

    public function test_lists_render_with_tabs(): void
    {
        $this->beAs($this->owner);
        $this->get('/expense')->assertOk()->assertSee('新建报销')->assertSee('本月概览');
        $this->get('/expense?tab=pending')->assertOk();
        $this->get('/expense?tab=payable')->assertOk();
        $this->get('/expense/create')->assertOk()->assertSee('费用明细');
    }

    public function test_amount_validation(): void
    {
        $this->beAs($this->owner);
        $this->post('/expense', [
            'title' => 'X', 'category' => 'other',
            'items' => [['date' => now()->toDateString(), 'category' => 'other', 'amount' => -5]],
        ])->assertSessionHasErrors('items.0.amount');
    }
}
