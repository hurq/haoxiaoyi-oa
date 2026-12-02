<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\TaxService;

class TaxServiceTest extends TestCase
{
    public function test_cumulative_tax_brackets(): void
    {
        $t = new TaxService();
        $this->assertSame(0.0, $t->cumulativeTax(0));
        $this->assertSame(1080.0, $t->cumulativeTax(36000));       // 3% 全额
        $this->assertEqualsWithDelta(1080.10, $t->cumulativeTax(36001), 0.01); // 进入 10% 档
        $this->assertSame(11880.0, $t->cumulativeTax(144000));     // 144000*10%-2520
        // 300000*20%-16920 = 43080
        $this->assertSame(43080.0, $t->cumulativeTax(300000));
    }

    public function test_month_tax_is_cumulative_minus_paid(): void
    {
        $t = new TaxService();
        // 累计应纳税 36000 → 应缴 1080；此前已缴 1000 → 本月 80
        $this->assertSame(80.0, $t->monthTax(36000, 1000));
        // 已缴超过应缴 → 不退(0)
        $this->assertSame(0.0, $t->monthTax(10000, 5000));
    }
}