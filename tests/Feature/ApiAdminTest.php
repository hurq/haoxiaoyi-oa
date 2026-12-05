<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Company;
use App\Models\ReserveAccount;
use App\Models\ReserveTransaction;
use App\Models\PunchLocation;

class ApiAdminTest extends TestCase
{
    use RefreshDatabase;

    private function boss(): string
    {
        $c = Company::withoutGlobalScopes()->create([
            'name' => '管理API公司', 'code' => 'ADM01', 'plan' => 'pro', 'status' => 'active', 'activated_at' => now(),
        ]);
        app(\App\Services\CompanyProvisioner::class)->provision($c, ['phone' => '13611112222', 'name' => '老板', 'password' => 'boss123456']);
        return $this->postJson('/api/v1/login', ['phone' => '13611112222', 'password' => 'boss123456', 'client' => 'mp'])->json('data.token');
    }

    public function test_settings_get_and_save(): void
    {
        $t = $this->boss();
        $g = $this->withToken($t)->getJson('/api/v1/settings');
        $g->assertOk()->assertJsonPath('code', 0);
        $this->assertEquals(160, $g->json('data.geo_radius_m'));

        $s = $this->withToken($t)->postJson('/api/v1/settings', [
            'geo_lat' => 26.0932, 'geo_lng' => 119.3375, 'geo_radius_m' => 200,
            'day_work_hours' => 8, 'lunch_break_minutes' => 60, 'week_work_hours' => 40,
            'flex_earliest_start' => '07:30', 'flex_latest_start' => '09:30',
            'flex_earliest_leave' => '16:00', 'flex_latest_leave' => '19:00',
            'allow_outdoor_punch' => true, 'max_late_minutes' => 10,
        ]);
        $s->assertOk()->assertJsonPath('code', 0);
        $this->assertEquals(200, $this->withToken($t)->getJson('/api/v1/settings')->json('data.geo_radius_m'));

        // 非法半径
        $this->withToken($t)->postJson('/api/v1/settings', array_merge([
            'geo_lat' => 26.0, 'geo_lng' => 119.3, 'geo_radius_m' => 99999,
            'day_work_hours' => 8, 'lunch_break_minutes' => 60, 'week_work_hours' => 40,
            'flex_earliest_start' => '07:30', 'flex_latest_start' => '09:30',
            'flex_earliest_leave' => '16:00', 'flex_latest_leave' => '19:00',
        ]))->assertStatus(422);
    }

    public function test_punch_locations_crud_and_toggle(): void
    {
        $t = $this->boss();
        $this->withToken($t)->postJson('/api/v1/punch-locations', ['name' => '软件园', 'lat' => 26.1, 'lng' => 119.34, 'radius_m' => 150])->assertOk();
        $l = $this->withToken($t)->getJson('/api/v1/punch-locations');
        $l->assertOk();
        $this->assertCount(1, $l->json('data.locations'));
        $id = $l->json('data.locations.0.id');
        $this->assertFalse($l->json('data.multi_enabled'));

        $tg = $this->withToken($t)->postJson('/api/v1/punch-locations/toggle');
        $tg->assertOk()->assertJsonPath('data.multi_enabled', true);

        $this->withToken($t)->deleteJson('/api/v1/punch-locations/' . $id)->assertOk();
        $this->assertSame(0, PunchLocation::count());
    }

    public function test_reserve_apply_and_approve(): void
    {
        $t = $this->boss();
        $g = $this->withToken($t)->getJson('/api/v1/reserve');
        $g->assertOk();
        $accId = $g->json('data.accounts.0.id');
        $balance = (float) $g->json('data.accounts.0.balance');
        $this->assertGreaterThan(0, $balance);

        $a = $this->withToken($t)->postJson('/api/v1/reserve', [
            'account_id' => $accId, 'type' => 'spend', 'amount' => 120,
            'description' => '办公用品', 'occurred_at' => '2026-12-04',
        ]);
        $a->assertOk()->assertJsonPath('code', 0);
        $txId = $a->json('data.id');

        // 超余额拒绝
        $this->withToken($t)->postJson('/api/v1/reserve', [
            'account_id' => $accId, 'type' => 'spend', 'amount' => $balance + 9999,
            'description' => '超支', 'occurred_at' => '2026-12-04',
        ])->assertJsonPath('code', 4005);

        $p = $this->withToken($t)->getJson('/api/v1/reserve?scope=pending');
        $p->assertOk();
        $this->assertCount(1, $p->json('data.items'));

        $this->withToken($t)->postJson('/api/v1/reserve/' . $txId . '/approve')->assertOk();
        $after = (float) $this->withToken($t)->getJson('/api/v1/reserve')->json('data.accounts.0.balance');
        $this->assertEquals($balance - 120, $after);
    }

    public function test_overview_caps_include_admin_entries(): void
    {
        $t = $this->boss();
        $ov = $this->withToken($t)->getJson('/api/v1/me/overview');
        $ov->assertOk();
        $this->assertTrue($ov->json('data.caps.settings'));
        $this->assertTrue($ov->json('data.caps.locations'));
        $this->assertTrue($ov->json('data.caps.reserve'));
    }
}
