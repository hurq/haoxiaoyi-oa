<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Company;
use App\Models\User;
use App\Models\Employee;
use App\Services\CompanyProvisioner;
use Illuminate\Support\Facades\Hash;

class JoinFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeCompany(): Company
    {
        $company = Company::withoutGlobalScopes()->create([
            'name' => '测试科技有限公司', 'code' => 'TESTCODE01', 'contact_phone' => '13900000000',
            'plan' => 'free', 'status' => 'active', 'activated_at' => now(),
        ]);
        app(CompanyProvisioner::class)->provision($company, [
            'phone' => '13900000000', 'name' => '老板', 'password' => 'Boss@12345', 'position' => '管理员',
        ]);
        return $company;
    }

    public function test_join_page_renders_with_valid_code(): void
    {
        $c = $this->makeCompany();
        $this->get('/join/' . $c->code)->assertOk()->assertSee('加入「' . $c->name . '」', false);
    }

    public function test_join_without_code_shows_code_input(): void
    {
        $this->get('/join')->assertOk()->assertSee('员工加入企业');
    }

    public function test_employee_self_join_creates_account_and_logs_in(): void
    {
        $c = $this->makeCompany();
        $r = $this->post('/join/' . $c->code, [
            'name' => '小赵', 'phone' => '13811112222', 'position' => '销售',
            'password' => 'emp123456', 'password2' => 'emp123456', 'agree' => 1,
        ]);
        $r->assertRedirect(route('dashboard'));
        $u = User::withoutGlobalScopes()->where('phone', '13811112222')->first();
        $this->assertNotNull($u);
        $this->assertSame($c->id, (int) $u->company_id);
        $this->assertTrue($u->hasRole('employee'));
        $this->assertDatabaseHas('employees', ['company_id' => $c->id, 'phone' => '13811112222', 'status' => 'onboarded']);
        $this->assertAuthenticatedAs($u);

        // 加入后可打卡/查工资条等（拥有基础自助权限）
        $this->get('/payroll/mine')->assertOk();
    }

    public function test_duplicate_phone_join_rejected(): void
    {
        $c = $this->makeCompany();
        $this->post('/join/' . $c->code, ['name' => 'A', 'phone' => '13822223333', 'password' => 'p123456', 'password2' => 'p123456', 'agree' => 1]);
        $this->post('/join/' . $c->code, ['name' => 'B', 'phone' => '13822223333', 'password' => 'p123456', 'password2' => 'p123456', 'agree' => 1])
            ->assertSessionHasErrors('phone');
    }

    public function test_invalid_code_join_blocked(): void
    {
        $this->makeCompany();
        $this->post('/join/NOSUCHCODE', ['name' => 'X', 'phone' => '13833334444', 'password' => 'p123456', 'password2' => 'p123456', 'agree' => 1])
            ->assertRedirect(); // controller 处理：无效码
        $this->assertDatabaseMissing('users', ['phone' => '13833334444']);
    }

    public function test_boss_invite_page_shows_link_and_qr(): void
    {
        $c = $this->makeCompany();
        $boss = User::withoutGlobalScopes()->where('phone', '13900000000')->first();
        $this->be($boss);
        $this->get('/employees/invite')->assertOk()
            ->assertSee('/join/' . $c->code, false)
            ->assertSee('qrcode.min.js')
            ->assertSee('邀请同事加入', false);
    }
}
