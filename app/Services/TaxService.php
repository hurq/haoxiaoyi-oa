<?php

namespace App\Services;

/**
 * 个人所得税——工资薪金累计预扣预缴法（国家税务总局公告2018年第61号，国标）。
 * 累计应纳税所得额按下表计算"累计应缴税额"，当月应扣 = 累计应缴 - 已预缴。
 */
class TaxService
{
    /** [上限, 税率, 速算扣除数] —— 全年累计应纳税所得额 */
    private const BRACKETS = [
        [36000, 0.03, 0],
        [144000, 0.10, 2520],
        [300000, 0.20, 16920],
        [420000, 0.25, 31920],
        [660000, 0.30, 52920],
        [960000, 0.35, 85920],
        [PHP_INT_MAX, 0.45, 181920],
    ];

    /** 基本减除费用（起征点）5000/月 */
    public const MONTHLY_THRESHOLD = 5000.0;

    /** 按累计应纳税所得额计算累计应纳税额 */
    public function cumulativeTax(float $cumulativeTaxable): float
    {
        $cumulativeTaxable = max(0.0, $cumulativeTaxable);
        foreach (self::BRACKETS as [$cap, $rate, $quick]) {
            if ($cumulativeTaxable <= $cap) {
                return round(max(0.0, $cumulativeTaxable * $rate - $quick), 2);
            }
        }
        return 0.0;
    }

    /**
     * 当月应预扣税额 = 累计应纳税额(含本月) - 本年已预缴税额
     */
    public function monthTax(float $cumulativeTaxableIncludingCurrent, float $taxPaidBefore): float
    {
        return round(max(0.0, $this->cumulativeTax($cumulativeTaxableIncludingCurrent) - $taxPaidBefore), 2);
    }
}