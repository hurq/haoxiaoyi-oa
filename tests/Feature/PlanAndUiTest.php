<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Plan;
use App\Services\CompanyProvisioner;
use Illuminate\Support\Facades\Hash;

class PlanAndUiTest extends TestCase
{
    use RefreshDatabase;

    private function super(): User
    {
        $u = User::withoutGlobalScopes()->create([
            'company_id' => 0, 'name' => '超管', 'phone' => '13000000000',
            'password' => Hash::make('Admin@12345'), 'is_super_admin' => true, 'status' => 'active',
        ]);
        return $u;
    }

    public function test_plans_seeded_and_page_lists_them(): void
    {
        $this->super();
        $this->seed(\Database\Seeders\PlanSeeder::class);
        $this->assertGreaterThanOrEqual(4, Plan::withoutGlobalScopes()->count());
        $this->be(User::withoutGlobalScopes()->where('phone', '13000000000')->first());
        $this->get('/platform/plans')->assertOk()
            ->assertSee('免费版')->assertSee('专业版')->assertSee('permissions[]', false);
    }

    public function test_super_admin_can_edit_plan_permissions(): void
    {
        $this->seed(\Database\Seeders\PlanSeeder::class);
        $this->be($this->super());
        $trial = Plan::withoutGlobalScopes()->where('slug', 'trial')->first();
        $this->post('/platform/plans/' . $trial->id . '/update', [
            'name' => '试用版', 'permissions' => ['attendance.punch', 'leave.apply'], 'active' => 1,
        ])->assertRedirect();
        $this->assertSame(['attendance.punch', 'leave.apply'], Plan::withoutGlobalScopes()->find($trial->id)->permissions);
    }

    public function test_admin_article_editor_has_wysiwyg(): void
    {
        $this->be($this->super());
        $this->get('/admin/articles/create')->assertOk()
            ->assertSee('id="rte"', false)
            ->assertSee('cmsInsertImg', false);
    }

    public function test_employee_attach_from_media_url(): void
    {
        $company = Company::withoutGlobalScopes()->create([
            'name' => '好小蚁科技', 'code' => 'URLTEST', 'plan' => 'free', 'status' => 'active', 'activated_at' => now(),
        ]);
        $owner = app(CompanyProvisioner::class)->provision($company, [
            'phone' => '13500001111', 'name' => '老板', 'password' => 'Boss@12345',
        ]);
        $this->be($owner);
        session(['current_company_id' => $company->id]);
        $emp = Employee::withoutGlobalScopes()->where('company_id', $company->id)->first();
        $this->post('/employees/' . $emp->id . '/files', [
            'type' => 'contract', 'url' => '/storage/media/contract.jpg',
        ])->assertRedirect();
        $this->assertDatabaseHas('employee_files', ['employee_id' => $emp->id, 'type' => 'contract', 'path' => '/storage/media/contract.jpg']);
        $this->assertSame('signed', $emp->fresh()->contract_status);
    }

    public function test_download_split_page_and_file(): void
    {
        $this->seed(\Database\Seeders\SiteCmsSeeder::class);
        $home = $this->get('/')->getContent();
        $this->assertStringContainsString('/download"', $home);
        $this->get('/download')->assertOk()->assertSee('/download/file', false);
        // 无自定义、无实体文件时，/download/file 也返回 200（说明页兜底）
        $this->get('/download/file')->assertOk();
    }

    public function test_platform_page_uses_app_layout_no_appbar(): void
    {
        $this->be($this->super());
        $html = $this->get('/platform')->assertOk()->getContent();
        $this->assertStringNotContainsString('class="appbar"', $html);
        $this->assertStringContainsString('平台控制台', $html);
    }

    public function test_sitemap_txt_and_json(): void
    {
        $this->get('/sitemap.txt')->assertOk()->assertSee('/features', false);
        $this->get('/sitemap.json')->assertOk()->assertJsonStructure(['name', 'baseUrl', 'urlset']);
        $this->get('/')->assertOk()->assertSee('/sitemap.txt', false)->assertSee('/llms.txt', false);
    }

    public function test_register_defaults_to_pro_plan(): void
    {
        $this->post('/register', [
            'company_name' => '新公司', 'owner_name' => '张三', 'phone' => '13712341234',
            'password' => 'secret123', 'password2' => 'secret123', 'agree' => 1,
        ])->assertRedirect(route('dashboard'));
        $this->assertSame('pro', Company::withoutGlobalScopes()->where('name', '新公司')->value('plan'));
    }

    public function test_super_admin_can_manage_company_user(): void
    {
        $company = Company::withoutGlobalScopes()->create([
            'name' => '受管公司', 'code' => 'MGR001', 'plan' => 'pro', 'status' => 'active', 'activated_at' => now(),
        ]);
        $boss = app(CompanyProvisioner::class)->provision($company, [
            'phone' => '13600001234', 'name' => '老板', 'password' => 'Boss@12345',
        ]);
        $super = $this->super();
        $this->be($super);
        session(['current_company_id' => $company->id]);
        // 进入公司后可禁用该公司一个账户（不再权限不足）
        $this->post('/security/user/' . $boss->id . '/disable')->assertRedirect();
        $this->assertSame('disabled', User::withoutGlobalScopes()->find($boss->id)->status);
    }
}
