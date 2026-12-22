<?php

namespace App\Services\Pricing;

class CarMarketPriceCalculator
{
    /** @var array<string, string> */
    public const ACCIDENT_MAP = [
        'condAccidentNone' => 'accident_none',
        'condAccidentFront' => 'accident_front',
        'condAccidentRear' => 'accident_rear',
        'condAccidentSide' => 'accident_side',
        'condAccidentSides' => 'accident_sides',
        'condAccidentPaintFull' => 'paint_full',
        'condAccidentPaintSides' => 'paint_sides',
    ];

    public const ACCIDENT_DEFAULT = 'paint_bumper';

    /** @var array<string, string> */
    public const REGION_MAP = [
        'E' => 'east',
        'W' => 'west',
        'M' => 'central',
        'N' => 'north',
        'S' => 'south',
    ];

    public function accidentConditionCode(string $conditionKey): string
    {
        return self::ACCIDENT_MAP[$conditionKey] ?? self::ACCIDENT_DEFAULT;
    }

    public function regionCode(string $regionKey): string
    {
        return self::REGION_MAP[$regionKey] ?? $regionKey;
    }

    public function mileageFactor(string $mileageKey): float
    {
        if ($mileageKey === 'condMilageU10') {
            return 0.1;
        }

        if ($mileageKey === 'condMilageU100') {
            return 0.0;
        }

        return -0.5;
    }

    public function statusFactor(string $statusKey): float
    {
        if ($statusKey === 'condBodyNew' || $statusKey === 'condBodyVGood') {
            return 0.05;
        }

        if ($statusKey === 'condBodyGood') {
            return 0.0;
        }

        return -0.15;
    }

    /**
     * Legacy parity: $price * (1 + conAccidentV + condMilage + condStatus + regionV) then number_format(price,2)
     */
    public function calculate(float $basePrice, float $accidentFactor, float $mileageFactor, float $statusFactor, float $regionFactor): string
    {
        $price = $basePrice * (1 + $accidentFactor + $mileageFactor + $statusFactor + $regionFactor);

        return number_format($price, 2, '.', ',');
    }

    public function formatRemark(int|string $requestNumber, string $carId, string $make, string $model, string $accidentKey, string $mileageKey, string $statusKey, string $regionKey, int|string|null $year): string
    {
        return $requestNumber.'|'.$carId.'|'.$make.'|'.$model.'|'.$accidentKey.'|'.$mileageKey.'|'.$statusKey.'|'.$regionKey.'|'.$year;
    }
}
