<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\User;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Department;
use App\Models\AttendanceDaily;

class RobustnessTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
    }

    private function signIn(string $phone): User
    {
        $u = User::withoutGlobalScopes()->where('phone', $phone)->first();
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id ?: $this->company->id]);
        return $u;
    }

    public function test_user_can_change_own_password(): void
    {
        $this->signIn('13107632710');
        $this->post('/profile/password', [
            'current_password' => 'Hxy@2026', 'password' => 'NewPass@2026', 'password_confirmation' => 'NewPass@2026',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPass@2026', User::withoutGlobalScopes()->where('phone', '13107632710')->first()->password));
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.change_password']);
    }

    public function test_change_password_rejects_wrong_current(): void
    {
        $this->signIn('13107632710');
        $this->post('/profile/password', [
            'current_password' => 'WRONG', 'password' => 'NewPass@2026', 'password_confirmation' => 'NewPass@2026',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_super_admin_in_company_can_generate_payroll(): void
    {
        // 回归：超管进入公司后 user.company 为空，不得 500
        $this->signIn('13000000000');
        $this->post('/platform/switch/' . $this->company->id);
        $this->post('/payroll/generate', ['period' => '2026-11'])->assertRedirect();
        $this->assertDatabaseHas('payroll_runs', ['company_id' => $this->company->id, 'period' => '2026-11']);
    }

    public function test_onboard_duplicate_phone_is_friendly_error(): void
    {
        // 先存在同公司同手机号账户
        User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '已有', 'phone' => '13855550001', 'password' => 'x123456', 'status' => 'active',
        ]);

        $this->signIn('13107632710');
        $this->from(route('employees.create'))
            ->post('/employees', [
                'name' => '重复号', 'phone' => '13855550001', 'employee_no' => 'HXY901',
                'entry_date' => '2026-11-01',
            ])->assertSessionHasErrors('phone');
        $this->assertDatabaseMissing('employees', ['employee_no' => 'HXY901']);
    }

    public function test_attendance_close_marks_absent(): void
    {
        [$u, $emp] = $this->makeEmployee('13800090001', '全勤工', 'employee');
        // 2026-11-24 是周二(工作日)，无人打卡
        $this->artisan('oa:attendance-close', ['date' => '2026-11-24'])->assertSuccessful();

        $daily = AttendanceDaily::withoutGlobalScopes()->where('employee_id', $emp->id)->where('work_date', '2026-11-24')->first();
        $this->assertNotNull($daily);
        $this->assertSame('absent', $daily->status);
    }

    private function makeEmployee(string $phone, string $name, string $roleSlug): array
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => $name, 'phone' => $phone, 'password' => 'pw123456', 'status' => 'active',
        ]);
        $user->roles()->sync([Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', $roleSlug)->first()->id]);
        $emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => $name, 'phone' => $phone,
            'employee_no' => 'R' . substr($phone, -4), 'status' => 'onboarded', 'entry_date' => '2019-01-01',
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        return [$user, $emp];
    }
}