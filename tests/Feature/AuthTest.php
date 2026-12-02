<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use App\Models\User;
use App\Models\LoginLog;
use App\Services\SecurityService;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('好小蚁科技 OA');
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_login_with_phone_and_password(): void
    {
        $res = $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026']);
        $res->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('老板');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/login', ['phone' => '13107632710', 'password' => 'wrong'])
            ->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_account_locks_after_max_failed_attempts(): void
    {
        $boss = User::withoutGlobalScopes()->where('phone', '13107632710')->first();
        $this->assertNotSame(SecurityService::MAX_FAILED - 1, $boss->failed_login_count);

        for ($i = 0; $i < SecurityService::MAX_FAILED; $i++) {
            $this->post('/login', ['phone' => '13107632710', 'password' => 'bad']);
        }

        $boss->refresh();
        $this->assertEquals('locked', $boss->status);
        $this->assertNotNull($boss->locked_until);

        // 锁定期内即使密码正确也不能登录
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'])
            ->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_login_records_security_log_and_device_type(): void
    {
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari',
        ])->assertRedirect(route('dashboard'));

        $log = LoginLog::withoutGlobalScopes()->where('success', true)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('mobile', $log->device_type);
        $this->assertSame('Safari', $log->browser);
        $this->assertSame('iOS', $log->os);
    }

    public function test_second_login_different_ip_flagged_as_anomaly(): void
    {
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], ['REMOTE_ADDR' => '223.104.3.1']);
        $this->post('/logout');
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026'], ['REMOTE_ADDR' => '112.51.9.9'])
            ->assertRedirect(route('dashboard'));

        $this->assertTrue(
            LoginLog::withoutGlobalScopes()->where('success', true)->latest('id')->first()->is_anomalous
        );
    }

    public function test_logout_clears_session(): void
    {
        $this->post('/login', ['phone' => '13107632710', 'password' => 'Hxy@2026']);
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
