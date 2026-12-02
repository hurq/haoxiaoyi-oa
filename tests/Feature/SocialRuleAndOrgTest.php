<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\User;
use App\Models\Employee;
use App\Models\EmployeeFile;
use App\Models\Department;
use App\Models\Role;
use App\Models\PayrollItem;
use App\Services\PayrollService;
use Illuminate\Support\Carbon;

class SocialRuleAndOrgTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected CompanySetting $settings;
    protected PayrollService $pay;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
        $this->settings = CompanySetting::withoutGlobalScopes()->where('company_id', $this->company->id)->first();
        $this->pay = app(PayrollService::class);
    }

    private function signIn(string $phone): User
    {
        $u = User::withoutGlobalScopes()->where('phone', $phone)->first();
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id ?: $this->company->id]);
        return $u;
    }

    private function makeEmp(string $phone, string $name, string $entryDate): Employee
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => $name, 'phone' => $phone, 'password' => 'x1234567', 'status' => 'active',
        ]);
        return Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => $name, 'phone' => $phone,
            'employee_no' => 'S' . substr($phone, -4), 'status' => 'onboarded', 'entry_date' => $entryDate,
            'has_social_insurance' => true, 'insurance_start_month' => null,
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
    }

    public function test_social_insurance_starts_after_configured_months(): void
    {
        $this->settings->update(['social_insurance_after_months' => 3]);
        $emp = $this->makeEmp('13722220001', '新员工', '2026-09-15'); // 满3个月=12-15，12月起缴

        // 11月工资：未满3个月 → 无五险
        $cNov = $this->pay->computeItem($emp, $this->settings, '2026-11');
        $this->assertSame(0.0, (float) $cNov['social_personal']);
        $this->assertSame(0.0, (float) $cNov['social_company']);

        // 12月工资：满3个月 → 五险
        $cDec = $this->pay->computeItem($emp, $this->settings, '2026-12');
        $this->assertEqualsWithDelta(464.10, (float) $cDec['social_personal'], 0.01);

        // 员工指定起缴月优先
        $emp->update(['insurance_start_month' => '2027-01-01']);
        $cDec2 = $this->pay->computeItem($emp, $this->settings, '2026-12');
        $this->assertSame(0.0, (float) $cDec2['social_personal']);
    }

    public function test_onboard_with_files_stores_archive_and_marks_signed(): void
    {
        $this->signIn('13107632710');
        $this->post('/employees', [
            'name' => '带附件入职', 'phone' => '13933330001', 'employee_no' => 'HXY201',
            'entry_date' => '2026-11-01', 'gender' => 'female', 'position' => '行政',
            'contract_file' => UploadedFile::fake()->create('contract.pdf', 30, 'application/pdf'),
            'id_card_file' => UploadedFile::fake()->image('id.jpg'),
            'diploma_file' => UploadedFile::fake()->image('diploma.jpg'),
        ])->assertRedirect();

        $emp = Employee::withoutGlobalScopes()->where('phone', '13933330001')->first();
        $this->assertSame('female', $emp->gender);
        $this->assertSame('signed', $emp->contract_status);
        $this->assertSame(3, EmployeeFile::withoutGlobalScopes()->where('employee_id', $emp->id)->count());
        // 社保起缴月按规则（默认0=立即，此处为 null）
        $this->assertNull($emp->insurance_start_month);
    }

    public function test_department_crud(): void
    {
        $this->signIn('13107632710');
        $this->post('/departments', ['name' => '市场部'])->assertRedirect();
        $dept = Department::withoutGlobalScopes()->where('name', '市场部')->where('company_id', $this->company->id)->first();
        $this->assertNotNull($dept);

        $this->post('/departments/' . $dept->id, ['name' => '市场部（华东）'])->assertRedirect();
        $this->assertSame('市场部（华东）', $dept->fresh()->name);

        // 空部门可删
        $this->post('/departments/' . $dept->id . '/delete')->assertRedirect();
        $this->assertNull($dept->fresh());

        // 有在职员工不可删
        $root = Department::withoutGlobalScopes()->where('company_id', $this->company->id)->where('code', 'ROOT')->first();
        $this->post('/departments/' . $root->id . '/delete')->assertSessionHasErrors();
    }
}