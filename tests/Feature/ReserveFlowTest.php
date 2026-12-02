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
use App\Models\ReserveAccount;
use App\Models\ReserveTransaction;
use App\Models\Notification;

class ReserveFlowTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected ReserveAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
        $this->account = ReserveAccount::withoutGlobalScopes()->where('company_id', $this->company->id)->first();
    }

    private function makeEmployee(string $phone, string $name, string $roleSlug): array
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => $name, 'phone' => $phone, 'password' => 'pwd12345', 'status' => 'active',
        ]);
        $user->roles()->sync(Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', $roleSlug)->first()->id);
        $emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => $name, 'phone' => $phone,
            'employee_no' => 'R' . substr($phone, -4), 'status' => 'onboarded', 'entry_date' => '2020-01-01',
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        return [$user, $emp];
    }

    private function signIn(User $u): void
    {
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id ?: $this->company->id]);
    }

    public function test_spend_decreases_balance_after_approval(): void
    {
        [$u, $emp] = $this->makeEmployee('13644440001', '张三', 'employee');
        $this->signIn($u);
        $this->post('/reserve', [
            'account_id' => $this->account->id, 'type' => 'spend', 'amount' => 3000,
            'category' => '办公用品', 'description' => '采购纸张文具', 'occurred_at' => '2026-11-10',
        ])->assertRedirect(route('reserve.index'));

        $tx = ReserveTransaction::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first();
        $this->assertSame('pending', $tx->status);

        // 老板(总管理)审批通过
        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->post('/reserve/tx/' . $tx->id . '/approve')->assertRedirect();

        $this->account->refresh();
        $this->assertSame(2000.0, (float) $this->account->balance); // 5000-3000
    }

    public function test_replenish_increases_balance(): void
    {
        [$u, $emp] = $this->makeEmployee('13644440002', '李四', 'employee');
        $this->signIn($u);
        $this->post('/reserve', [
            'account_id' => $this->account->id, 'type' => 'replenish', 'amount' => 2000,
            'description' => '补充备用金', 'occurred_at' => '2026-11-11',
        ]);
        $tx = ReserveTransaction::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first();
        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->post('/reserve/tx/' . $tx->id . '/approve');

        $this->account->refresh();
        $this->assertSame(7000.0, (float) $this->account->balance);
    }

    public function test_spend_below_threshold_notifies_backend(): void
    {
        [$u, $emp] = $this->makeEmployee('13644440003', '王五', 'employee');
        $this->signIn($u);
        $this->post('/reserve', [
            'account_id' => $this->account->id, 'type' => 'spend', 'amount' => 4500,
            'description' => '大额采购', 'occurred_at' => '2026-11-12',
        ]);
        $tx = ReserveTransaction::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first();
        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->post('/reserve/tx/' . $tx->id . '/approve');

        $this->account->refresh();
        $this->assertSame(500.0, (float) $this->account->balance);
        $this->assertTrue($this->account->isLow()); // 500 <= 1000

        $note = Notification::withoutGlobalScopes()->where('type', 'reserve_low')->latest('id')->first();
        $this->assertNotNull($note);
        $this->assertStringContainsString('备用金余额不足', $note->title);
    }

    public function test_spend_over_balance_rejected(): void
    {
        [$u] = $this->makeEmployee('13644440004', '赵六', 'employee');
        $this->signIn($u);
        $this->post('/reserve', [
            'account_id' => $this->account->id, 'type' => 'spend', 'amount' => 99999,
            'description' => '超支', 'occurred_at' => '2026-11-12',
        ])->assertSessionHasErrors('amount');
    }

    public function test_employee_cannot_access_reserve_approval(): void
    {
        [$u] = $this->makeEmployee('13644440005', '钱七', 'employee');
        $this->signIn($u);
        $this->get('/reserve/pending')->assertForbidden();
        $this->get('/reserve/accounts')->assertForbidden();
    }
}