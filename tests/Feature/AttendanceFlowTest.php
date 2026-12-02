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
use App\Models\PunchRecord;
use App\Models\AttendanceDaily;
use App\Models\AttendancePatch;
use App\Models\OvertimeRequest;
use App\Services\AttendanceService;
use Illuminate\Support\Carbon;

class AttendanceFlowTest extends TestCase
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
        $user->employee; // 关联可见
        return [$user, $emp];
    }

    /** 登录并写入租户上下文（模拟 SecurityService 成功登录时设置 session 的行为） */
    private function signIn(User $u): void
    {
        $this->be($u);
        $cid = $u->is_super_admin ? $this->company->id : $u->company_id;
        $this->session(['current_company_id' => $cid]);
    }

    public function test_punch_within_range_creates_success_and_daily(): void
    {
        [$u, $emp] = $this->makeEmployee('13911110001', '张三', 'employee', Department::withoutGlobalScopes()->first());
        $this->signIn($u);

        $this->post('/attendance/punch', [
            'type' => 'in', 'lat' => (float) $this->cfg->geo_lat, 'lng' => (float) $this->cfg->geo_lng,
        ])->assertRedirect(route('attendance.today'));

        $rec = PunchRecord::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first();
        $this->assertSame('success', $rec->status);
        $this->assertTrue($rec->in_range);
        $this->assertEquals(0, $rec->distance_m);
        $this->assertDatabaseHas('attendance_daily', ['employee_id' => $emp->id, 'first_in' => $rec->at->format('H:i:s')]);
    }

    public function test_punch_out_of_range_rejected(): void
    {
        [$u, $emp] = $this->makeEmployee('13911110002', '李四', 'employee', Department::withoutGlobalScopes()->first());
        $this->signIn($u);
        // 约 1.1km 外
        // 相对中心点北移约 2.2 公里，必然超出围栏（与默认坐标具体值无关）
        $this->post('/attendance/punch', ['type' => 'in', 'lat' => (float) $this->cfg->geo_lat + 0.02, 'lng' => (float) $this->cfg->geo_lng]);
        $rec = PunchRecord::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first();
        $this->assertSame('rejected', $rec->status);
        $this->assertStringContainsString('超出打卡范围', $rec->reject_reason);
        $this->assertDatabaseMissing('attendance_daily', ['employee_id' => $emp->id]);
    }

    public function test_late_minutes_when_after_latest_start(): void
    {
        [$u, $emp] = $this->makeEmployee('13911110003', '王五', 'employee', Department::withoutGlobalScopes()->first());
        $svc = app(AttendanceService::class);
        $lat = (float) $this->cfg->geo_lat; $lng = (float) $this->cfg->geo_lng;
        $svc->punch($emp, 'in', $lat, $lng, 'normal', null, null, null, Carbon::parse('2026-11-03 10:30:00'));
        $svc->punch($emp, 'out', $lat, $lng, 'normal', null, null, null, Carbon::parse('2026-11-03 19:30:00'));
        $daily = AttendanceDaily::withoutGlobalScopes()->where('employee_id', $emp->id)->where('work_date', '2026-11-03')->first();
        $this->assertSame(30, (int) $daily->late_minutes);
        $this->assertSame(0, (int) $daily->early_minutes);
        $this->assertSame('late', $daily->status);
    }

    public function test_full_attendance_when_punctual(): void
    {
        [$u, $emp] = $this->makeEmployee('13911110004', '赵六', 'employee', Department::withoutGlobalScopes()->first());
        $svc = app(AttendanceService::class);
        $lat = (float) $this->cfg->geo_lat; $lng = (float) $this->cfg->geo_lng;
        $svc->punch($emp, 'in', $lat, $lng, 'normal', null, null, null, Carbon::parse('2026-11-03 08:30:00'));
        $svc->punch($emp, 'out', $lat, $lng, 'normal', null, null, null, Carbon::parse('2026-11-03 17:30:00'));
        $daily = AttendanceDaily::withoutGlobalScopes()->where('employee_id', $emp->id)->where('work_date', '2026-11-03')->first();
        $this->assertSame('normal', $daily->status);
        $this->assertTrue($daily->has_full_attendance);
        $this->assertSame(450, (int) $daily->work_minutes); // 08:30->17:30=540 - 90午休=450
    }

    public function test_patch_approval_creates_punch_and_recomputes(): void
    {
        [$u, $emp] = $this->makeEmployee('13911110005', '钱七', 'employee', Department::withoutGlobalScopes()->first());
        $bossUser = User::withoutGlobalScopes()->where('phone', '13107632710')->first();
        $bossEmp = $bossUser->employee;
        $this->signIn($bossUser);

        $patch = AttendancePatch::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id,
            'work_date' => '2026-11-04', 'type' => 'in', 'time' => '08:00:00', 'reason' => '外出', 'status' => 'pending',
        ]);

        $this->post('/patch/' . $patch->id . '/approve')->assertRedirect();
        $patch->refresh();
        $this->assertSame('approved', $patch->status);
        $this->assertDatabaseHas('punch_records', ['employee_id' => $emp->id, 'source' => 'patch', 'work_date' => '2026-11-04']);
        $this->assertDatabaseHas('attendance_daily', ['employee_id' => $emp->id, 'work_date' => '2026-11-04', 'first_in' => '08:00:00']);
    }

    public function test_overtime_store_and_approve(): void
    {
        [$u, $emp] = $this->makeEmployee('13911110006', '孙八', 'employee', Department::withoutGlobalScopes()->first());
        $this->signIn($u);
        $this->post('/overtime', [
            'work_date' => '2026-11-05', 'start_time' => '18:00', 'end_time' => '20:30',
            'reason' => '赶项目', 'settlement' => 'pay',
        ])->assertRedirect(route('overtime.index'));

        $o = OvertimeRequest::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first();
        $this->assertEqualsWithDelta(2.5, (float) $o->hours, 0.01);

        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $this->post('/overtime/' . $o->id . '/approve')->assertRedirect();
        $o->refresh();
        $this->assertSame('approved', $o->status);
    }

    public function test_employee_cannot_access_approval(): void
    {
        [$u, $emp] = $this->makeEmployee('13911110007', '周九', 'employee', Department::withoutGlobalScopes()->first());
        $this->signIn($u);
        $this->get('/patch/pending')->assertForbidden();
        $this->get('/attendance/team')->assertForbidden();
    }

    public function test_manager_scope_only_own_branch(): void
    {
        $root = Department::withoutGlobalScopes()->where('code', 'ROOT')->first();
        $deptA = Department::withoutGlobalScopes()->create(['company_id' => $this->company->id, 'name' => 'A部', 'parent_id' => $root->id]);
        $deptA->update(['path' => $root->id . '/' . $deptA->id]);
        $sub = Department::withoutGlobalScopes()->create(['company_id' => $this->company->id, 'name' => 'A1组', 'parent_id' => $deptA->id]);
        $sub->update(['path' => $deptA->path . '/' . $sub->id]);
        $otherDept = Department::withoutGlobalScopes()->create(['company_id' => $this->company->id, 'name' => 'B部', 'parent_id' => $root->id]);
        $otherDept->update(['path' => $root->id . '/' . $otherDept->id]);

        [$mgr, $mgrEmp] = $this->makeEmployee('13911110008', '经理A', 'manager', $deptA);
        $this->makeEmployee('13911110009', '下属A1', 'employee', $sub);
        $this->makeEmployee('13911110010', '旁系B', 'employee', $otherDept);

        $this->signIn($mgr);
        $res = $this->get('/attendance/team');
        $res->assertOk()->assertSee('经理A')->assertSee('下属A1')->assertDontSee('旁系B');
    }
}
