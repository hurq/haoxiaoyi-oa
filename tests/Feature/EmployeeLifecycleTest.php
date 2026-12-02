<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\User;
use App\Models\Employee;
use App\Models\SalaryStructure;
use App\Models\Role;
use App\Models\Department;
use App\Services\EmployeeService;

class EmployeeLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
    }

    private function owner(): User
    {
        $u = User::withoutGlobalScopes()->where('phone', '13107632710')->first();
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id]);
        return $u;
    }

    private function signInEmployeeRole(): User
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '普通员工', 'phone' => '13577770001', 'password' => 'pw', 'status' => 'active',
        ]);
        $user->roles()->sync(Role::withoutGlobalScopes()->where('slug', 'employee')->where('company_id', $this->company->id)->first()->id);
        Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => '普通员工', 'phone' => '13577770001',
            'employee_no' => 'HXY900', 'status' => 'onboarded', 'entry_date' => '2020-01-01',
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        $this->be($user);
        $this->session(['current_company_id' => $this->company->id]);
        return $user;
    }

    public function test_onboard_creates_account_employee_and_structure(): void
    {
        $this->owner();
        $this->post('/employees', [
            'name' => '新员工', 'phone' => '13577770101', 'employee_no' => 'HXY101',
            'entry_date' => '2026-11-01', 'position' => '开发', 'base_wage' => 4400,
        ])->assertRedirect();

        $emp = Employee::withoutGlobalScopes()->where('phone', '13577770101')->first();
        $this->assertNotNull($emp);
        $this->assertSame('onboarded', $emp->status);
        $this->assertSame('pending_sign', $emp->contract_status);
        $this->assertNotNull($emp->user);
        $this->assertTrue(SalaryStructure::withoutGlobalScopes()->where('employee_id', $emp->id)->exists());
        // 默认密码=手机号后6位，可登录
        $this->assertTrue(\Hash::check('770101', $emp->user->password));
    }

    public function test_contract_archive_sets_signed_and_compliance_ok(): void
    {
        $this->owner();
        $this->post('/employees', [
            'name' => '合同工', 'phone' => '13577770102', 'employee_no' => 'HXY102', 'entry_date' => '2026-10-01',
        ]);
        $emp = Employee::withoutGlobalScopes()->where('phone', '13577770102')->first();
        $this->post('/employees/' . $emp->id . '/contract', [
            'contract_type' => 'fixed', 'contract_start' => '2026-10-01', 'contract_end' => '2029-10-01',
            'scan' => UploadedFile::fake()->create('c.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $emp->refresh();
        $this->assertSame('signed', $emp->contract_status);
        $this->assertNotNull($emp->contract_scan_path);
        $this->assertSame('ok', $emp->contractCompliance());
    }

    public function test_over_one_month_unsigned_flags_need_sign(): void
    {
        $this->owner();
        $this->post('/employees', [
            'name' => '漏签', 'phone' => '13577770103', 'employee_no' => 'HXY103', 'entry_date' => '2026-08-01',
        ]);
        $emp = Employee::withoutGlobalScopes()->where('phone', '13577770103')->first();
        $this->assertSame('need_sign', $emp->contractCompliance());
    }

    public function test_resign_disables_account_and_login_blocked(): void
    {
        $this->owner();
        $this->post('/employees', [
            'name' => '离职者', 'phone' => '13577770104', 'employee_no' => 'HXY104', 'entry_date' => '2026-01-01',
        ]);
        $emp = Employee::withoutGlobalScopes()->where('phone', '13577770104')->first();
        $this->post('/employees/' . $emp->id . '/resign', ['resignation_date' => '2026-11-20'])->assertRedirect();

        $emp->refresh();
        $this->assertSame('resigned', $emp->status);
        $this->assertSame('disabled', $emp->user->fresh()->status);

        // 停用账户无法登录
        $this->post('/logout');
        $this->post('/login', ['phone' => '13577770104', 'password' => '770104'])
            ->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_employee_role_cannot_manage(): void
    {
        $this->signInEmployeeRole();
        $this->get('/employees/create')->assertForbidden();
    }
}