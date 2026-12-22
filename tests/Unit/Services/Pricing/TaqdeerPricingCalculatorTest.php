<?php

namespace Tests\Unit\Services\Pricing;

use App\Services\Pricing\TaqdeerPricingCalculator;
use PHPUnit\Framework\TestCase;

class TaqdeerPricingCalculatorTest extends TestCase
{
    public function test_it_reverses_percentage_price_like_legacy_when_percentage_gt_zero(): void
    {
        $calc = new TaqdeerPricingCalculator;

        $result = $calc->pricePart(850, '15%');

        $this->assertSame('1,000.00', $result['PriceOriginal']);
        $this->assertSame('1,000.00', $result['PriceNoVAT']);
        $this->assertSame(850, $result['Price']);
        $this->assertSame('15%', $result['Percentage']);
    }

    public function test_it_keeps_zero_percentage_price_like_legacy_int_cast_path(): void
    {
        $calc = new TaqdeerPricingCalculator;

        $result = $calc->pricePart(500, '0%');

        $this->assertSame('500.00', $result['PriceOriginal']);
        $this->assertSame('500.00', $result['PriceNoVAT']);
        $this->assertSame(500, $result['Price']);
    }

    public function test_it_detects_discount_exceeded_like_legacy(): void
    {
        $calc = new TaqdeerPricingCalculator;

        $this->assertTrue($calc->discountExceeded('1000  (20%)', 0.15));
        $this->assertFalse($calc->discountExceeded('1000  (10%)', 0.15));
        $this->assertFalse($calc->discountExceeded('1000  (15%)', 0.15));
    }

    public function test_it_calculates_report_totals_like_legacy(): void
    {
        $calc = new TaqdeerPricingCalculator;

        $totals = $calc->reportTotals(1000.0, 10.0);

        $this->assertSame('100.00', $totals['DiscountAmount']);
        $this->assertSame('900.00', $totals['TotalWithDiscountNoVat']);
        $this->assertSame('135.00', $totals['Vat']);
        $this->assertSame('1,035.00', $totals['TotalWithVat']);
    }

    public function test_it_resolves_effective_discount_with_model_override_then_make_then_zero(): void
    {
        $calc = new TaqdeerPricingCalculator;

        $this->assertSame(0.25, $calc->effectiveDiscount(0.25, 0.10));
        $this->assertSame(0.10, $calc->effectiveDiscount(null, 0.10));
        $this->assertSame(0.0, $calc->effectiveDiscount(null, null));
        $this->assertSame(0.0, $calc->effectiveDiscount(0.0, 0.10)); // explicit model 0 overrides make
    }
}
