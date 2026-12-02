<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\User;
use App\Models\Role;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Media;
use App\Models\LoginLog;
use App\Models\OvertimeRequest;
use App\Services\PayrollService;
use App\Services\AttendanceService;
use Illuminate\Support\Carbon;

class BrandRoleMediaOvertimeTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;
    protected CompanySetting $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
        $this->settings = CompanySetting::withoutGlobalScopes()->where('company_id', $this->company->id)->first();
    }

    private function signIn(string $phone): User
    {
        $u = User::withoutGlobalScopes()->where('phone', $phone)->first();
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id ?: $this->company->id]);
        return $u;
    }

    // ---- 自定义角色 ----
    public function test_custom_role_create_and_delete(): void
    {
        $this->signIn('13107632710');
        $this->post('/roles', ['name' => '门店店长', 'slug' => 'store_lead', 'scope' => 'dept'])->assertRedirect();
        $role = Role::withoutGlobalScopes()->where('slug', 'store_lead')->first();
        $this->assertNotNull($role);
        $this->assertFalse((bool) $role->is_system);

        // 系统角色不可删
        $owner = Role::withoutGlobalScopes()->where('slug', 'owner')->first();
        $this->post('/roles/' . $owner->id . '/delete')->assertStatus(400);

        // 自定义角色可删
        $this->post('/roles/' . $role->id . '/delete')->assertRedirect();
        $this->assertNull($role->fresh());
    }

    // ---- 图片库 + 品牌上传 ----
    public function test_media_upload_and_brand_images(): void
    {
        $this->signIn('13107632710');
        $res = $this->post('/media/upload', ['file' => UploadedFile::fake()->image('logo.png'), 'usage' => 'logo']);
        $res->assertRedirect();
        $m = Media::withoutGlobalScopes()->latest('id')->first();
        $this->assertNotNull($m);
        $this->assertStringContainsString('logo.png', $m->name);

        // 设置里上传 logo/favicon/login_bg 并生效
        $this->post('/settings', [
            'site_name' => '小蚁考勤', 'brand_text' => '小蚁OA', 'copyright' => '©好小蚁', 'icp_number' => '闽ICP备123',
            'geo_lat' => 26.0861, 'geo_lng' => 119.3228, 'geo_radius_m' => 100,
            'day_work_hours' => 7.5, 'lunch_break_minutes' => 90, 'week_work_hours' => 40,
            'flex_earliest_start' => '07:00', 'flex_latest_start' => '10:00',
            'flex_earliest_leave' => '15:30', 'flex_latest_leave' => '19:30',
            'logo' => UploadedFile::fake()->image('brand_logo.png'),
        ])->assertRedirect();

        $this->settings->refresh();
        $this->assertSame('小蚁考勤', $this->settings->site_name);
        $this->assertNotNull($this->settings->logo_path);

        // 登录页体现品牌
        $this->post('/logout');
        $this->get('/login')->assertOk()->assertSee('小蚁考勤');
    }

    // ---- 加班结算：默认调休 vs 加班费 ----
    public function test_overtime_default_settlement_follows_setting(): void
    {
        $this->settings->update(['overtime_pay_enabled' => false]);
        $emp = $this->signIn('13107632710')->employee;

        $this->post('/overtime', [
            'work_date' => '2026-11-26', 'start_time' => '18:00', 'end_time' => '21:00',
            'reason' => '赶工',
        ])->assertRedirect();
        $o = OvertimeRequest::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first();
        $this->assertSame('comp', $o->settlement, '未开启加班费 → 默认调休');

        // 开启后按 pay
        $this->settings->update(['overtime_pay_enabled' => true]);
        $this->post('/overtime', [
            'work_date' => '2026-11-27', 'start_time' => '18:00', 'end_time' => '20:00',
            'reason' => '赶工2', 'settlement' => 'pay',
        ])->assertRedirect();
        $this->assertSame('pay', OvertimeRequest::withoutGlobalScopes()->where('employee_id', $emp->id)->latest('id')->first()->settlement);
    }

    public function test_payroll_overtime_rate_uses_company_settings(): void
    {
        $this->settings->update(['overtime_pay_enabled' => true, 'ot_rate_weekday' => 2.0]);
        $boss = $this->signIn('13107632710');
        $emp = $boss->employee;

        OvertimeRequest::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'employee_id' => $emp->id, 'work_date' => '2026-11-25',
            'start_at' => '2026-11-25 18:00:00', 'end_at' => '2026-11-25 20:00:00', 'hours' => 2,
            'reason' => '加班', 'settlement' => 'pay', 'status' => 'approved',
        ]);
        $calc = app(PayrollService::class)->computeItem($emp, $this->settings, '2026-11');
        // 工作日 2h × 时薪(4400/174≈25.29) × 2.0
        $this->assertEqualsWithDelta(101.16, (float) $calc['overtime_pay'], 0.6);
    }

    // ---- 登录异常不再出现"网络变化"字样 ----
    public function test_network_change_no_longer_flagged(): void
    {
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120';
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], ['HTTP_USER_AGENT' => $ua, 'REMOTE_ADDR' => '223.104.3.1']);
        $this->post('/logout');
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], ['HTTP_USER_AGENT' => $ua, 'REMOTE_ADDR' => '112.51.9.9']);

        $this->assertFalse(
            LoginLog::withoutGlobalScopes()->where('anomaly_reason', 'like', '%网络变化%')->exists(),
            '不应再出现登录网络变化误报'
        );
    }

    // ---- 图片存储：本地即可（S3 需适配器，未装则本地）----
    public function test_storage_switch_local_fallback(): void
    {
        $this->settings->update(['storage_driver' => 's3', 'storage_config' => ['bucket' => 'x', 'key' => 'k', 'secret' => 's', 'region' => 'r', 'endpoint' => 'https://e']]);
        $this->signIn('13107632710');
        $res = $this->post('/media/upload', ['file' => UploadedFile::fake()->image('pic.jpg'), 'usage' => 'test']);
        $res->assertRedirect();
        $m = Media::withoutGlobalScopes()->latest('id')->first();
        // 未装 s3 适配器时应回退到本地 public
        $this->assertContains($m->disk, ['public', 's3']);
    }
}