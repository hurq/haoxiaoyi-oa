<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\GeoService;
use App\Services\ScheduleService;
use App\Models\CompanySetting;

class AttendanceRuleTest extends TestCase
{
    private function setting(array $over = []): CompanySetting
    {
        $s = new CompanySetting();
        $s->fill(array_merge([
            'geo_lat' => 26.0861, 'geo_lng' => 119.3228, 'geo_radius_m' => 100,
            'day_work_hours' => 7.5, 'lunch_break_minutes' => 90,
            'big_small_week_start' => '2026-11-02', // 周一(大周 anchor)
            'big_week_single_rest' => true,
            'flex_latest_start' => '10:00:00',
        ], $over));
        return $s;
    }

    public function test_haversine_one_degree_equator(): void
    {
        $g = new GeoService();
        $d = $g->distance(0.0, 0.0, 0.0, 1.0);
        $this->assertEqualsWithDelta(111194, $d, 60);
    }

    public function test_in_range_within_radius(): void
    {
        $g = new GeoService();
        // 约 50 米偏移
        $this->assertTrue($g->inRange(26.0861, 119.3228, 26.08655, 119.3228, 100));
        $this->assertFalse($g->inRange(26.0861, 119.3228, 26.0961, 119.3228, 100));
    }

    public function test_workday_and_big_small_week(): void
    {
        $s = new ScheduleService();
        $cfg = $this->setting();
        $this->assertTrue($s->isWorkday($cfg, '2026-11-02'));   // 周一
        $this->assertFalse($s->isWorkday($cfg, '2026-11-08'));  // 周日
        $this->assertTrue($s->isWorkday($cfg, '2026-11-07'));   // 周六 大周(week0) -> 上班
        $this->assertFalse($s->isWorkday($cfg, '2026-11-14'));  // 周六 小周(week1) -> 休
        $this->assertTrue($s->isWorkday($cfg, '2026-11-21'));   // 周六 大周(week2) -> 上班
    }

    public function test_required_and_expected_out(): void
    {
        $s = new ScheduleService();
        $cfg = $this->setting();
        $this->assertSame(450, $s->requiredMinutes($cfg, '2026-11-03')); // 7.5h
        $this->assertSame(0, $s->requiredMinutes($cfg, '2026-11-08'));   // 周日
        // 09:00 到岗 -> +450(+午休90)=18:00 离岗
        $this->assertSame('18:00:00', $s->expectedOutAt($cfg, '09:00:00', '2026-11-03'));
    }

    public function test_wgs84_passthrough_unchanged(): void
    {
        $g = new GeoService();
        [$lat, $lng] = $g->toWgs84(26.0861, 119.3228, 'wgs84');
        $this->assertSame(26.0861, $lat);
        $this->assertSame(119.3228, $lng);
    }

    public function test_gcj02_to_wgs84_fuzhou(): void
    {
        $g = new GeoService();
        $cLat = 26.092830; $cLng = 119.333616; // 东二环泰禾广场 高德GCJ-02
        [$lat, $lng] = $g->toWgs84($cLat, $cLng, 'gcj02');
        $off = $g->distance($cLat, $cLng, $lat, $lng);
        // GCJ-02 与 GPS(WGS84) 在该区域存在百米级系统偏移，转换应修正它（合理区间 50~1200 米）
        $this->assertGreaterThan(50, $off);
        $this->assertLessThan(1200, $off);
    }

    public function test_bd09_to_wgs84_offset_larger_than_gcj(): void
    {
        $g = new GeoService();
        $cLat = 26.092830; $cLng = 119.333616;
        [$gLat, $gLng] = $g->toWgs84($cLat, $cLng, 'gcj02');
        [$bLat, $bLng] = $g->toWgs84($cLat, $cLng, 'bd09');
        $gOff = $g->distance($cLat, $cLng, $gLat, $gLng);
        $bOff = $g->distance($cLat, $cLng, $bLat, $bLng);
        // 百度坐标(BD-09)相对 GPS 偏移更大
        $this->assertGreaterThan($gOff, $bOff);
    }
}
