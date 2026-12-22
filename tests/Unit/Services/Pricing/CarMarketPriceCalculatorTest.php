<?php

namespace Tests\Unit\Services\Pricing;

use App\Services\Pricing\CarMarketPriceCalculator;
use PHPUnit\Framework\TestCase;

class CarMarketPriceCalculatorTest extends TestCase
{
    public function test_it_maps_legacy_condition_keys_and_defaults(): void
    {
        $calc = new CarMarketPriceCalculator;

        $this->assertSame('accident_none', $calc->accidentConditionCode('condAccidentNone'));
        $this->assertSame('accident_front', $calc->accidentConditionCode('condAccidentFront'));
        $this->assertSame('accident_rear', $calc->accidentConditionCode('condAccidentRear'));
        $this->assertSame('accident_side', $calc->accidentConditionCode('condAccidentSide'));
        $this->assertSame('accident_sides', $calc->accidentConditionCode('condAccidentSides'));
        $this->assertSame('paint_full', $calc->accidentConditionCode('condAccidentPaintFull'));
        $this->assertSame('paint_sides', $calc->accidentConditionCode('condAccidentPaintSides'));
        $this->assertSame('paint_bumper', $calc->accidentConditionCode('condAccidentPaintPumber'));
        $this->assertSame('paint_bumper', $calc->accidentConditionCode('unknown'));
    }

    public function test_it_maps_mileage_and_status_with_legacy_defaults(): void
    {
        $calc = new CarMarketPriceCalculator;

        $this->assertSame(0.1, $calc->mileageFactor('condMilageU10'));
        $this->assertSame(0.0, $calc->mileageFactor('condMilageU100'));
        $this->assertSame(-0.5, $calc->mileageFactor('anything_else'));

        $this->assertSame(0.05, $calc->statusFactor('condBodyNew'));
        $this->assertSame(0.05, $calc->statusFactor('condBodyVGood'));
        $this->assertSame(0.0, $calc->statusFactor('condBodyGood'));
        $this->assertSame(-0.15, $calc->statusFactor('anything_else'));
    }

    public function test_it_calculates_and_formats_like_legacy_get_car_prices(): void
    {
        $calc = new CarMarketPriceCalculator;

        // base 10000 * (1 + 0.0 + 0.1 + 0.05 + 0.2) = 13500.00
        $this->assertSame('13,500.00', $calc->calculate(10000, 0.0, 0.1, 0.05, 0.2));

        // legacy else/default branches: accident default paint bumper factor example -0.1, mileage else -0.5, status else -0.15, region 0
        $this->assertSame('2,500.00', $calc->calculate(10000, -0.1, -0.5, -0.15, 0.0));
    }

    public function test_it_builds_legacy_remark_string(): void
    {
        $calc = new CarMarketPriceCalculator;

        $this->assertSame(
            '55|CAR1|Toyota|Camry|condAccidentNone|condMilageU10|condBodyGood|E|2024',
            $calc->formatRemark(55, 'CAR1', 'Toyota', 'Camry', 'condAccidentNone', 'condMilageU10', 'condBodyGood', 'E', 2024)
        );
    }
}
