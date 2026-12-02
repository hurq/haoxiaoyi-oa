<?php

namespace App\Services;

/**
 * 五险计算（费率来自 company_settings.social_insurance_rates，后台可调；不含公积金）。
 * 个人部分计入工资条，单位部分仅后台可见。
 */
class SocialInsuranceService
{
    private const TYPES = [
        'pension' => '养老',
        'medical' => '医疗',
        'unemployment' => '失业',
        'injury' => '工伤',
        'maternity' => '生育',
        'housing_fund' => '公积金',
    ];

    /**
     * @param array $rates 配置 ['base_min'=>, 'base_max'=>, 'pension'=>['company'=>,'personal'=>], ...]
     */
    public function compute(array $rates, float $base): array
    {
        $min = $rates['base_min'] ?? 0;
        $max = $rates['base_max'] ?? null;
        if ($min > 0) {
            $base = max($base, (float) $min);
        }
        if ($max !== null) {
            $base = min($base, (float) $max);
        }
        $base = round($base, 2);

        $detail = [];
        $personal = 0.0;
        $company = 0.0;
        foreach (self::TYPES as $key => $label) {
            $r = $rates[$key] ?? null;
            if (!$r) {
                continue;
            }
            $p = round($base * (float) ($r['personal'] ?? 0), 2);
            $c = round($base * (float) ($r['company'] ?? 0), 2);
            $detail[$key] = ['label' => $label, 'base' => $base, 'personal' => $p, 'company' => $c];
            $personal += $p;
            $company += $c;
        }

        return [
            'base' => $base,
            'personal' => round($personal, 2),
            'company' => round($company, 2),
            'detail' => $detail,
        ];
    }
}