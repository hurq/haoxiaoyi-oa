<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Company;
use App\Models\CalendarMemo;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Support\Facades\Hash;

class MemoFlowTest extends TestCase
{
    use RefreshDatabase;

    private function ctx(string $phone = '13500008888'): array
    {
        $company = Company::withoutGlobalScopes()->create([
            'name' => '备忘测试公司', 'code' => 'MEMO001', 'plan' => 'pro', 'status' => 'active', 'activated_at' => now(),
        ]);
        $user = app(CompanyProvisioner::class)->provision($company, [
            'phone' => $phone, 'name' => '测试人', 'password' => 'Boss@12345',
        ]);
        $this->be($user);
        session(['current_company_id' => $company->id]);
        return [$company, $user];
    }

    public function test_calendar_page_renders_real_month_grid(): void
    {
        $this->ctx();
        $html = $this->get('/calendar')->assertOk()->getContent();
        $this->assertStringContainsString('日程备忘', $html);
        $this->assertStringContainsString('class="cal"', $html);
        $this->assertStringContainsString('上一月', $html);
        $this->assertStringContainsString('下一月', $html);
    }

    public function test_can_create_view_update_and_delete_memo(): void
    {
        [, $user] = $this->ctx();
        $date = now()->toDateString();
        $this->post('/calendar', ['memo_date' => $date, 'title' => '下午对齐考勤规则', 'content' => '会议室', 'color' => '#16a34a'])
            ->assertRedirect();
        $memo = CalendarMemo::where('user_id', $user->id)->where('title', '下午对齐考勤规则')->first();
        $this->assertNotNull($memo);
        $this->assertSame($date, $memo->memo_date->toDateString());

        $this->get('/calendar')->assertOk()->assertSee('下午对齐考勤规则');

        $this->post('/calendar/' . $memo->id, ['memo_date' => $date, 'title' => '改为上午', 'content' => null, 'color' => '#ea8a1f'])
            ->assertRedirect();
        $this->assertSame('改为上午', $memo->fresh()->title);

        $this->post('/calendar/' . $memo->id . '/delete')->assertRedirect();
        $this->assertNull($memo->fresh());
    }

    public function test_cannot_touch_others_memo(): void
    {
        [$company, $user] = $this->ctx();
        $memo = CalendarMemo::create([
            'company_id' => $company->id, 'user_id' => $user->id, 'memo_date' => now()->toDateString(),
            'title' => '私人备忘', 'color' => '#1677ff',
        ]);
        // 另一个账号
        $other = User::withoutGlobalScopes()->create([
            'company_id' => $company->id, 'name' => '路人', 'phone' => '13500009999',
            'password' => Hash::make('x123456'), 'status' => 'active',
        ]);
        $this->be($other);
        session(['current_company_id' => $company->id]);
        $this->post('/calendar/' . $memo->id, ['memo_date' => now()->toDateString(), 'title' => '偷改', 'color' => '#1677ff'])->assertForbidden();
        $this->post('/calendar/' . $memo->id . '/delete')->assertForbidden();
        $this->assertSame('私人备忘', $memo->fresh()->title);

        // 他人备忘不出现在我的日历数据里
        $html = $this->get('/calendar')->getContent();
        $this->assertStringNotContainsString('私人备忘', $html);
    }

    public function test_month_navigation(): void
    {
        $this->ctx();
        $this->get('/calendar?month=2026-01')->assertOk()->assertSee('2026年1月');
        $this->get('/calendar?month=bad')->assertOk(); // 回落到当前月
    }
}
