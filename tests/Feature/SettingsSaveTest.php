<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;
use App\Models\CompanySetting;

class SettingsSaveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function boss()
    {
        $u = \App\Models\User::withoutGlobalScopes()->where('phone', '13107632710')->first();
        $this->be($u);
        $this->session(['current_company_id' => $u->company_id]);
        return $u;
    }

    public function test_settings_form_has_no_nested_forms(): void
    {
        $this->boss();
        $html = $this->get('/settings')->assertOk()->getContent();
        // <form ... id="brandForm"> 之前不应再出现未闭合 form；粗略断言：brandForm 前只有一个 departments.store form 且已闭合
        $opens = substr_count($html, '<form');
        $closes = substr_count($html, '</form>');
        $this->assertSame($opens, $closes, 'form 开合必须配对（无嵌套）');
        $this->assertStringContainsString('openGeoPicker', $html);
        $this->assertStringContainsString('openMediaPicker', $html);
        $this->assertStringContainsString('api.tianditu.gov.cn', $html);
        $this->assertStringContainsString('MAP_KEY', $html);
        $this->assertStringNotContainsString('天地图选点', $html);
        $this->assertStringContainsString('地图定位', $html);
    }

    public function test_save_settings_with_logo_url(): void
    {
        $this->boss();
        $res = $this->post('/settings', [
            'site_name' => '小蚁考勤', 'brand_text' => '小蚁OA', 'copyright' => '©好小蚁',
            'logo_path' => '/storage/20261130/abc.png',
            'geo_lat' => 26.0861, 'geo_lng' => 119.3228, 'geo_radius_m' => 150,
            'allow_outdoor_punch' => 1, 'max_late_minutes' => 10,
            'day_work_hours' => 7.5, 'lunch_break_minutes' => 90, 'week_work_hours' => 40,
            'flex_earliest_start' => '07:00', 'flex_latest_start' => '10:00',
            'flex_earliest_leave' => '15:30', 'flex_latest_leave' => '19:30',
            'big_week_single_rest' => 1, 'contract_warn_days' => 30, 'min_wage' => 2030,
            'overtime_pay_enabled' => 1, 'ot_rate_weekday' => 1.5, 'ot_rate_restday' => 2, 'ot_rate_holiday' => 3,
            'social_insurance_after_months' => 2, 'storage_driver' => 'local',
        ]);
        $res->assertRedirect();
        $s = CompanySetting::withoutGlobalScopes()->where('company_id', $this->company())->first();
        $this->assertSame('小蚁考勤', $s->site_name);
        $this->assertSame('/storage/20261130/abc.png', $s->logo_path);
        $this->assertSame(150, (int) $s->geo_radius_m);
        $this->assertTrue((bool) $s->overtime_pay_enabled);
        $this->assertSame(2, (int) $s->social_insurance_after_months);
    }

    public function test_media_browse_returns_json(): void
    {
        $this->boss();
        $this->getJson('/media/browse')->assertOk()->assertJsonPath('code', 0)->assertJsonStructure(['code', 'msg', 'data']);
    }

    private function company(): int
    {
        return \App\Models\Company::withoutGlobalScopes()->first()->id;
    }
}