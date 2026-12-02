<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\Company;
use App\Models\User;
use App\Models\Role;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->company = Company::first();
    }

    private function signIn(User $u): void
    {
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id ?: $this->company->id]);
    }

    public function test_security_page_lists_login_logs(): void
    {
        // 制造成功+失败登录记录（真实登录流程，写入 session 租户）
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120',
        ]);
        $this->post('/logout');
        $this->post('/login', ['phone' => '13107632710', 'password' => 'wrong']);

        $this->signIn(User::withoutGlobalScopes()->where('phone', '13107632710')->first());
        $res = $this->get('/security');
        $res->assertOk()->assertSee('登录日志')
            ->assertSee('13107632710')
            ->assertSee('desktop');
    }

    public function test_employee_cannot_access_security(): void
    {
        $user = User::withoutGlobalScopes()->create([
            'company_id' => $this->company->id, 'name' => '员工', 'phone' => '13588880001', 'password' => 'pw', 'status' => 'active',
        ]);
        $user->roles()->sync(Role::withoutGlobalScopes()->where('company_id', $this->company->id)->where('slug', 'employee')->first()->id);
        $this->signIn($user);
        $this->get('/security')->assertForbidden();
    }
}