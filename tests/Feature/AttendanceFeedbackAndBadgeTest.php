<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\AttendancePatch;
use App\Models\OvertimeRequest;
use App\Models\LeaveType;
use App\Services\AttendanceService;
use Illuminate\Support\Carbon;

class AttendanceFeedbackAndBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected CompanySetting $cfg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
        $this->cfg = CompanySetting::withoutGlobalScopes()->where('company_id', $this->company->id)->first();
    }

    private function makeEmployee(string $phone, string $name, string $roleSlug, ?Department $dept): array
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => $name, 'phone' => $phone,
            'password' => 'pwd12345', 'status' => 'active',
        ]);
        $user->roles()->sync(Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', $roleSlug)->first()->id);
        $emp = Employee::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'user_id' => $user->id, 'name' => $name,
            'phone' => $phone, 'employee_no' => 'E' . substr($phone, -4),
            'department_id' => $dept?->id, 'status' => 'onboarded', 'entry_date' => '2025-01-01',
        ]);
        return [$user, $emp];
    }

    private function signIn(User $u): void
    {
        $this->be($u);
        $cid = $u->is_super_admin ? $this->company->id : $u->company_id;
        $this->session(['current_company_id' => $cid]);
    }

    /** 打卡后即时反馈需含“打卡成功 + 距公司 + 状态” */
    public function test_punch_flash_shows_status_and_distance(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 09:00:00')); // 周一，正常到岗
        [$u, $emp] = $this->makeEmployee('13711110001', '反馈甲', 'employee', Department::withoutGlobalScopes()->first());
        $this->signIn($u);

        $this->post('/attendance/punch', [
            'type' => 'in', 'lat' => (float) $this->cfg->geo_lat, 'lng' => (float) $this->cfg->geo_lng,
        ])->assertRedirect(route('attendance.today'))->assertSessionHas('status');

        $msg = session('status');
        $this->assertStringContainsString('上班打卡成功', $msg);
        $this->assertStringContainsString('距公司', $msg);
        $this->assertStringContainsString('正常', $msg);
    }

    /** todaySummary 净工时/剩余口径与 expectedOutAt 一致 */
    public function test_today_summary_progress(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 09:00:00'));
        [$u, $emp] = $this->makeEmployee('13711110002', '工时乙', 'employee', Department::withoutGlobalScopes()->first());
        $svc = app(AttendanceService::class);
        $svc->punch($emp, 'in', (float) $this->cfg->geo_lat, (float) $this->cfg->geo_lng, 'normal');

        // 空档（刚上班）
        $s0 = $svc->todaySummary($emp);
        $this->assertTrue($s0['is_workday']);
        $this->assertSame(450, $s0['required']);          // 7.5h
        $this->assertSame(0, $s0['worked']);
        $this->assertSame(450, $s0['remaining']);
        $this->assertSame('out', $s0['next_type']);

        // 到 14:00：(14:00-09:00)=300 − 午休90 = 210；剩余 240
        $this->travelTo(Carbon::parse('2026-11-30 14:00:00'));
        $s1 = $svc->todaySummary($emp);
        $this->assertSame(210, $s1['worked']);
        $this->assertSame(240, $s1['remaining']);
        $this->assertNotNull($s1['expected_out']);         // 09:00 + 7.5h + 90m = 17:30
    }

    /** 审批中心角标：老板可见 请假/补卡/加班 待审批数 */
    public function test_sidebar_pending_badges_for_approver(): void
    {
        $dept = Department::withoutGlobalScopes()->first();
        [$u, $emp] = $this->makeEmployee('13711110003', '下属丙', 'employee', $dept);

        $annual = LeaveType::withoutGlobalScopes()->where('company_id', $this->company->id)->where('enabled', true)->orderBy('sort')->first();
        LeaveRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'leave_type_id' => $annual?->id,
            'start_date' => '2026-11-17', 'end_date' => '2026-11-17', 'days' => 1.0, 'reason' => '事', 'status' => 'pending',
        ]);
        AttendancePatch::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id,
            'work_date' => '2026-11-04', 'type' => 'in', 'time' => '08:00:00', 'reason' => '忘', 'status' => 'pending',
        ]);
        OvertimeRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'work_date' => '2026-11-25',
            'start_at' => '2026-11-25 18:00:00', 'end_at' => '2026-11-25 20:00:00', 'hours' => 2,
            'reason' => '赶工', 'settlement' => 'comp', 'status' => 'pending',
        ]);

        $boss = User::withoutGlobalScopes()->where('phone', '13107632710')->first();
        $this->signIn($boss);
        $this->get('/dashboard')->assertOk()
            ->assertSee('请假审批', false)
            ->assertSee('补卡审批', false);

        // 角标数字：各 1，总计 3
        $res = $this->get('/dashboard');
        $res->assertSee('审批中心', false);
        // 通过响应体断言存在 badge（数值1/3）
        $html = $res->getContent();
        $this->assertMatchesRegularExpression('/审批中心.*?<span class="badge">3<\/span>/s', $html);
    }
}
