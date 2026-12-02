<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\User;
use App\Models\Role;
use App\Models\AuditLog;

class AuditAndErrorUiTest extends TestCase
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

    public function test_settings_save_writes_audit_log(): void
    {
        $this->signIn('13107632710');
        $this->post('/settings', [
            'company_name_on_attendance' => '好小蚁', 'geo_lat' => 26.0861, 'geo_lng' => 119.3228,
            'geo_radius_m' => 110, 'day_work_hours' => 7.5, 'lunch_break_minutes' => 90, 'week_work_hours' => 40,
            'flex_earliest_start' => '07:00', 'flex_latest_start' => '10:00',
            'flex_earliest_leave' => '15:30', 'flex_latest_leave' => '19:30',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.save']);
    }

    public function test_forbidden_page_is_friendly_and_names_permission(): void
    {
        $this->signIn('13107632710');
        // 员工角色无 payroll.view.company；用无权用户验证 403 页内容
        $u = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '临时', 'phone' => '13600001111', 'password' => 'x1234567', 'status' => 'active',
        ]);
        $u->roles()->sync([Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first()->id]);
        $this->be($u);
        $this->session(['current_company_id' => $this->company->id]);

        $res = $this->get('/payroll');
        $res->assertStatus(403)->assertSee('权限不足')->assertSee('角色权限');
    }

    public function test_audit_page_lists_actions(): void
    {
        $this->signIn('13107632710');
        $this->post('/payroll/generate', ['period' => '2026-11'])->assertRedirect();
        $res = $this->get('/audit');
        $res->assertOk()->assertSee('操作记录')->assertSee('生成薪资核算');
    }
}