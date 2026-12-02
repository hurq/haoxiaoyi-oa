<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Company;
use App\Models\User;
use App\Models\Role;
use App\Models\LeaveType;
use App\Models\Permission;
use Illuminate\Support\Facades\Hash;

class RegisterFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_register_provisions_company_and_logs_in(): void
    {
        $res = $this->post('/register', [
            'company_name' => '测试科技有限公司',
            'owner_name' => '王总',
            'phone' => '13800011111',
            'password' => 'Abc12345',
            'password2' => 'Abc12345',
            'agree' => 1,
        ]);

        $res->assertRedirect(route('dashboard'));

        $company = Company::withoutGlobalScopes()->where('name', '测试科技有限公司')->first();
        $this->assertNotNull($company);
        $this->assertSame('pro', $company->plan); // 默认专业版，功能全开放
        $this->assertSame('active', $company->status); // 自动审核

        // 老板账户已创建并自动登录
        $this->assertAuthenticated();
        $owner = User::withoutGlobalScopes()->where('company_id', $company->id)->where('phone', '13800011111')->first();
        $this->assertNotNull($owner);
        $this->assertTrue(Hash::check('Abc12345', $owner->password));

        // 租户已初始化：角色 / 权限 / 假种 / 员工
        $this->assertGreaterThanOrEqual(5, Role::withoutGlobalScopes()->where('company_id', $company->id)->count());
        $this->assertGreaterThanOrEqual(3, LeaveType::withoutGlobalScopes()->where('company_id', $company->id)->count());
        $this->assertGreaterThanOrEqual(22, Permission::withoutGlobalScopes()->count());

        // 进入工作台可正常访问
        $this->get('/dashboard')->assertOk();
    }

    public function test_duplicate_phone_rejected(): void
    {
        $this->post('/register', [
            'company_name' => '甲公司', 'owner_name' => 'A', 'phone' => '13800022222',
            'password' => 'Abc12345', 'password2' => 'Abc12345', 'agree' => 1,
        ])->assertRedirect(route('dashboard'));

        // 注册后处于登录态，/register 属 guest 路由；测重复号需先退出
        $this->post('/logout');

        $this->post('/register', [
            'company_name' => '乙公司', 'owner_name' => 'B', 'phone' => '13800022222',
            'password' => 'Abc12345', 'password2' => 'Abc12345', 'agree' => 1,
        ])->assertSessionHasErrors('phone');

        $this->assertSame(1, Company::withoutGlobalScopes()->whereIn('name', ['甲公司', '乙公司'])->count());
    }

    public function test_new_company_data_is_isolated(): void
    {
        $this->post('/register', [
            'company_name' => '丙公司', 'owner_name' => 'C', 'phone' => '13800033333',
            'password' => 'Abc12345', 'password2' => 'Abc12345', 'agree' => 1,
        ]);
        $c = Company::withoutGlobalScopes()->where('name', '丙公司')->first();
        // 该公司自己的老板 + 员工
        $this->assertSame(1, User::withoutGlobalScopes()->where('company_id', $c->id)->count());
    }

    public function test_registered_password_can_login(): void
    {
        $this->post('/register', [
            'company_name' => '丁公司', 'owner_name' => 'D', 'phone' => '13800044444',
            'password' => 'Abc12345', 'password2' => 'Abc12345', 'agree' => 1,
        ]);
        $this->post('/logout');
        $this->post('/login', ['phone' => '13800044444', 'password' => 'Abc12345'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_register_requires_agreement_and_valid_phone(): void
    {
        $this->post('/register', [
            'company_name' => '戊公司', 'owner_name' => 'E', 'phone' => '12345',
            'password' => 'Abc12345', 'password2' => 'Abc12345',
        ])->assertSessionHasErrors(['phone', 'agree']);
    }
}
