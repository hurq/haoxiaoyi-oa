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
use App\Models\Department;
use App\Models\Role;
use App\Models\LeaveType;
use App\Models\AttendanceDaily;
use App\Models\PunchRecord;
use App\Models\Document;

class DocumentAndAttendanceFixTest extends TestCase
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

    public function test_only_three_leave_types_enabled_by_default(): void
    {
        $enabled = LeaveType::withoutGlobalScopes()->where('company_id', $this->company->id)
            ->where('enabled', true)->pluck('key')->sort()->values()->all();
        $this->assertSame(['other', 'personal', 'sick'], $enabled);
    }

    public function test_quota_hidden_when_toggle_off_even_for_boss(): void
    {
        CompanySetting::withoutGlobalScopes()->where('company_id', $this->company->id)
            ->update(['leave_types_visible_to_employee' => false]);
        $this->signIn('13107632710');
        $this->get('/leave')->assertOk()->assertDontSee('假期额度', false);
    }

    public function test_calendar_renders_and_day_detail(): void
    {
        $this->signIn('13107632710');
        $this->get('/attendance/calendar?month=2026-11')->assertOk()->assertSee('月度考勤日历');

        $emp = $this->signIn('13107632710')->employee;
        PunchRecord::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id,
            'work_date' => '2026-11-20', 'at' => '2026-11-20 08:25:00', 'type' => 'in',
            'source' => 'normal', 'status' => 'success',
        ]);
        $res = $this->getJson('/attendance/day-detail?date=2026-11-20');
        $res->assertOk()->assertJsonPath('punches.0.time', '08:25:00');
    }

    public function test_boss_can_fix_employee_punch(): void
    {
        [$u, $emp] = $this->makeEmployee('13677770001', '小周', 'employee');
        $this->signIn('13107632710');

        $this->post('/attendance/fix', [
            'employee_id' => $emp->id, 'work_date' => '2026-11-21', 'time' => '08:55', 'type' => 'in', 'remark' => '补录',
        ])->assertRedirect();

        $this->assertDatabaseHas('punch_records', ['employee_id' => $emp->id, 'work_date' => '2026-11-21', 'type' => 'in', 'source' => 'patch']);
        $daily = AttendanceDaily::withoutGlobalScopes()->where('employee_id', $emp->id)->where('work_date', '2026-11-21')->first();
        $this->assertNotNull($daily);

        // 修改时间
        $p = PunchRecord::withoutGlobalScopes()->where('employee_id', $emp->id)->where('work_date', '2026-11-21')->first();
        $this->post('/attendance/fix/' . $p->id, [
            'employee_id' => $emp->id, 'work_date' => '2026-11-21', 'time' => '07:30', 'type' => 'in',
        ])->assertRedirect();
        $this->assertSame('07:30:00', substr(PunchRecord::withoutGlobalScopes()->find($p->id)->at->format('H:i:s'), 0, 8));

        // 删除
        $this->post('/attendance/fix/' . $p->id . '/delete')->assertRedirect();
        $this->assertDatabaseMissing('punch_records', ['id' => $p->id]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.punch_fix']);
    }

    public function test_employee_cannot_fix_others(): void
    {
        $this->makeEmployee('13677770002', '钱一', 'employee');
        $this->signIn('13677770002');
        $this->post('/attendance/fix', [
            'employee_id' => 999, 'work_date' => '2026-11-21', 'time' => '08:55', 'type' => 'in',
        ])->assertForbidden();
    }

    public function test_document_crud_and_secret_encrypted(): void
    {
        $this->signIn('13107632710');
        $res = $this->post('/documents', [
            'title' => '微信公众号后台', 'category' => 'credential',
            'content' => "账号:admin@fzant.com\n密码:Super@123", 'secret' => 1, 'remark' => '主账号',
        ]);
        $res->assertRedirect();
        $doc = Document::withoutGlobalScopes()->where('title', '微信公众号后台')->first();
        $this->assertNotNull($doc);
        // 库里存的不是明文
        $this->assertStringNotContainsString('Super@123', (string) $doc->getRawOriginal('content'));
        $this->assertStringContainsString('Super@123', \Illuminate\Support\Facades\Crypt::decryptString($doc->getRawOriginal('content')));

        // 老板看得到（manage 权限）
        $this->get('/documents/' . $doc->id)->assertOk()->assertSee('微信公众号后台');

        // 编辑
        $this->post('/documents/' . $doc->id, ['title' => '微信公众号后台2', 'category' => 'credential', 'content' => 'x', 'secret' => 1]);
        $this->assertSame('微信公众号后台2', $doc->fresh()->title);
    }

    public function test_employee_cannot_see_others_documents(): void
    {
        $this->makeEmployee('13677770003', '赵二', 'employee');
        // 员工创建一条
        $this->signIn('13677770003');
        $res = $this->post('/documents', ['title' => '我的笔记', 'category' => 'note', 'content' => 'abc']);
        $id = Document::withoutGlobalScopes()->where('title', '我的笔记')->first()->id;

        // 另一个员工看不到
        $u2 = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '张三', 'phone' => '13855550001', 'password' => 'x1234567', 'status' => 'active',
        ]);
        $u2->roles()->sync([Role::withoutGlobalScopes()->where('slug', 'employee')->first()->id => []]);
        Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $u2->id, 'name' => '张三', 'phone' => '13855550001',
            'employee_no' => 'Z9999', 'status' => 'onboarded', 'entry_date' => '2020-01-01',
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        $this->be($u2);
        $this->session(['current_company_id' => $this->company->id]);
        $this->get('/documents/' . $id)->assertForbidden();
        $this->get('/documents')->assertOk()->assertDontSee('我的笔记', false);
    }

    private function makeEmployee(string $phone, string $name, string $roleSlug): array
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => $name, 'phone' => $phone, 'password' => 'pw123456', 'status' => 'active',
        ]);
        $user->roles()->sync([Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', $roleSlug)->first()->id => []]);
        $emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => $name, 'phone' => $phone,
            'employee_no' => 'D' . substr($phone, -4), 'status' => 'onboarded', 'entry_date' => '2019-01-01',
            'department_id' => Department::withoutGlobalScopes()->first()->id,
        ]);
        return [$user, $emp];
    }
}