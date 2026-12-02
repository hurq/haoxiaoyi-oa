<?php

namespace App\Services;

/**
 * 地理计算：Haversine 球面距离（米）。用于 GPS 打卡围栏判定。
 */
class GeoService
{
    private const EARTH_RADIUS_M = 6371008.8;

    public function distance(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if (in_array(null, [$lat1, $lng1, $lat2, $lng2], true)) {
            return null;
        }
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $dPhi = deg2rad($lat2 - $lat1);
        $dLambda = deg2rad($lng2 - $lng1);

        $a = sin($dPhi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($dLambda / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round(self::EARTH_RADIUS_M * $c, 1);
    }

    public function inRange(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2, float $radiusM): bool
    {
        $d = $this->distance($lat1, $lng1, $lat2, $lng2);
        return $d !== null && $d <= $radiusM;
    }

    /**
     * 把任意来源坐标归一为 GPS/手机浏览器使用的 WGS84（天地图 CGCS2000 视同 WGS84）。
     * $from: wgs84|gcj02|bd09。打卡定位与围栏中心必须同系，否则会出现数百米到数公里偏差。
     */
    public function toWgs84(?float $lat, ?float $lng, string $from = 'wgs84'): array
    {
        if ($lat === null || $lng === null) {
            return [$lat, $lng];
        }
        return match ($from) {
            'gcj02' => $this->gcj02ToWgs84($lat, $lng),
            'bd09'  => $this->bd09ToWgs84($lat, $lng),
            default => [$lat, $lng],
        };
    }

    /** GCJ-02(高德/腾讯/谷歌中国) → WGS84，误差约 1~2 米，足够打卡用途。 */
    public function gcj02ToWgs84(float $lat, float $lng): array
    {
        if ($this->outOfChina($lat, $lng)) {
            return [$lat, $lng];
        }
        $a = 6378245.0;
        $ee = 0.00669342162296594323;
        $dLat = $this->transformLat($lng - 105.0, $lat - 35.0);
        $dLng = $this->transformLng($lng - 105.0, $lat - 35.0);
        $radLat = $lat / 180.0 * M_PI;
        $magic = 1 - $ee * sin($radLat) * sin($radLat);
        $sqrtMagic = sqrt($magic);
        $dLat = ($dLat * 180.0) / (($a * (1 - $ee)) / ($magic * $sqrtMagic) * M_PI);
        $dLng = ($dLng * 180.0) / ($a / $sqrtMagic * cos($radLat) * M_PI);
        return [round($lat - $dLat, 7), round($lng - $dLng, 7)];
    }

    /** BD-09(百度) → WGS84。 */
    public function bd09ToWgs84(float $lat, float $lng): array
    {
        $xPi = M_PI * 3000.0 / 180.0;
        $x = $lng - 0.0065;
        $y = $lat - 0.006;
        $z = sqrt($x * $x + $y * $y) - 0.00002 * sin($y * $xPi);
        $theta = atan2($y, $x) - 0.000003 * cos($x * $xPi);
        $gcjLng = $z * cos($theta);
        $gcjLat = $z * sin($theta);
        return $this->gcj02ToWgs84($gcjLat, $gcjLng);
    }

    /** WGS84 → BD-09（百度地图坐标），用于百度导航/展示 */
    public function wgs84ToBd09(float $lat, float $lng): array
    {
        [$gLat, $gLng] = $this->wgs84ToGcj02($lat, $lng);
        $xPi = M_PI * 3000.0 / 180.0;
        $z = sqrt($gLng * $gLng + $gLat * $gLat) + 0.00002 * sin($gLat * $xPi);
        $theta = atan2($gLat, $gLng) + 0.000003 * cos($gLng * $xPi);
        $bdLng = $z * cos($theta) + 0.0065;
        $bdLat = $z * sin($theta) + 0.006;
        return [round($bdLat, 6), round($bdLng, 6)];
    }

    /** WGS84 → GCJ-02（高德/腾讯坐标）。 */
    public function wgs84ToGcj02(float $lat, float $lng): array
    {
        if ($this->outOfChina($lat, $lng)) {
            return [$lat, $lng];
        }
        $a = 6378245.0;
        $ee = 0.00669342162296594323;
        $dLat = $this->transformLat($lng - 105.0, $lat - 35.0);
        $dLng = $this->transformLng($lng - 105.0, $lat - 35.0);
        $radLat = $lat / 180.0 * M_PI;
        $magic = 1 - $ee * sin($radLat) * sin($radLat);
        $sqrtMagic = sqrt($magic);
        $dLat = ($dLat * 180.0) / (($a * (1 - $ee)) / ($magic * $sqrtMagic) * M_PI);
        $dLng = ($dLng * 180.0) / ($a / $sqrtMagic * cos($radLat) * M_PI);
        return [round($lat + $dLat, 7), round($lng + $dLng, 7)];
    }

    private function outOfChina(float $lat, float $lng): bool
    {
        return !($lng > 73.66 && $lng < 135.05 && $lat > 3.86 && $lat < 53.55);
    }

    private function transformLat(float $x, float $y): float
    {
        $ret = -100.0 + 2.0 * $x + 3.0 * $y + 0.2 * $y * $y + 0.1 * $x * $y + 0.2 * sqrt(abs($x));
        $ret += (20.0 * sin(6.0 * $x * M_PI) + 20.0 * sin(2.0 * $x * M_PI)) * 2.0 / 3.0;
        $ret += (20.0 * sin($y * M_PI) + 40.0 * sin($y / 3.0 * M_PI)) * 2.0 / 3.0;
        $ret += (160.0 * sin($y / 12.0 * M_PI) + 320.0 * sin($y * M_PI / 30.0)) * 2.0 / 3.0;
        return $ret;
    }

    private function transformLng(float $x, float $y): float
    {
        $ret = 300.0 + $x + 2.0 * $y + 0.1 * $x * $x + 0.1 * $x * $y + 0.1 * sqrt(abs($x));
        $ret += (20.0 * sin(6.0 * $x * M_PI) + 20.0 * sin(2.0 * $x * M_PI)) * 2.0 / 3.0;
        $ret += (20.0 * sin($x * M_PI) + 40.0 * sin($x / 3.0 * M_PI)) * 2.0 / 3.0;
        $ret += (150.0 * sin($x / 12.0 * M_PI) + 300.0 * sin($x / 30.0 * M_PI)) * 2.0 / 3.0;
        return $ret;
    }
}
