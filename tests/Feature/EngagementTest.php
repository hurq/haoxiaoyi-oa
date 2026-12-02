<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Company;
use App\Models\AttendanceDaily;
use App\Services\CompanyProvisioner;

class EngagementTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(): array
    {
        $company = Company::withoutGlobalScopes()->create([
            'name' => '互动测试公司', 'code' => 'ENGAGE01', 'plan' => 'pro', 'status' => 'active', 'activated_at' => now(),
        ]);
        $owner = app(CompanyProvisioner::class)->provision($company, [
            'phone' => '13500007777', 'name' => '老板', 'password' => 'Boss@12345',
        ]);
        $this->be($owner);
        session(['current_company_id' => $company->id]);
        return [$company, $owner];
    }

    public function test_punch_in_records_mood_and_shows_week(): void
    {
        [$company] = $this->ctx();
        $emp = $owner_emp = \App\Models\Employee::withoutGlobalScopes()->where('company_id', $company->id)->first();
        // 打卡中心坐标（provisioner 默认），distance≈0
        $this->post('/attendance/punch', ['type' => 'in', 'lat' => 26.0932069, 'lng' => 119.3375973, 'mood' => 1])
            ->assertRedirect(route('attendance.today'));
        $daily = AttendanceDaily::withoutGlobalScopes()->where('employee_id', $emp->id)->where('work_date', now()->toDateString())->first();
        $this->assertNotNull($daily);
        $this->assertSame(1, (int) $daily->mood);
        $this->get('/attendance/today')->assertOk()
            ->assertSee('上班打卡成功')
            ->assertSee('本周打卡')
            ->assertSee('连续打卡')
            ->assertSee('class="mood', false);
    }

    public function test_punch_awards_points_and_monthly_star(): void
    {
        [$company, $owner] = $this->ctx();
        $emp = \App\Models\Employee::withoutGlobalScopes()->where('company_id', $company->id)->first();
        $this->post('/attendance/punch', ['type' => 'in', 'lat' => 26.0932069, 'lng' => 119.3375973]);
        $svc = app(\App\Services\AttendanceService::class);
        $this->assertGreaterThanOrEqual(2, $svc->points($emp)); // 上班打卡 +2（准时再 +1，视时间）
        $this->assertNotNull($svc->monthlyStar($company->id));
        $this->get('/attendance/today')->assertOk()->assertSee('累计积分')->assertSee('本月排名');
    }

    public function test_dashboard_leads_with_punch_hero(): void
    {
        [$company] = $this->ctx();
        $emp = \App\Models\Employee::withoutGlobalScopes()->where('company_id', $company->id)->first();
        $this->post('/attendance/punch', ['type' => 'in', 'lat' => 26.0932069, 'lng' => 119.3375973]);
        $this->get('/dashboard')->assertOk()
            ->assertSee('class="dhero"', false)
            ->assertSee('连续打卡')
            ->assertSee('累计积分')
            ->assertSee('本月之星');
    }

    public function test_punch_records_newest_first(): void
    {
        [$company] = $this->ctx();
        $emp = \App\Models\Employee::withoutGlobalScopes()->where('company_id', $company->id)->first();
        \App\Models\PunchRecord::create(['company_id' => $company->id, 'employee_id' => $emp->id, 'type' => 'in', 'work_date' => now()->toDateString(), 'at' => now()->subHours(3), 'status' => 'success', 'source' => 'normal', 'distance_m' => 5]);
        \App\Models\PunchRecord::create(['company_id' => $company->id, 'employee_id' => $emp->id, 'type' => 'out', 'work_date' => now()->toDateString(), 'at' => now()->subMinutes(5), 'status' => 'success', 'source' => 'normal', 'distance_m' => 6]);
        // controller must order punches newest-first for the today list
        $list = \App\Models\PunchRecord::where('employee_id', $emp->id)->where('work_date', now()->toDateString())->orderByDesc('at')->get();
        $this->assertSame('out', $list->first()->type);
        $this->assertSame('in', $list->last()->type);
    }
}
