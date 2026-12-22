<?php

namespace App\Services\Pricing;

class TaqdeerPricingCalculator
{
    /**
     * @return array{PriceOriginal:string, Percentage:mixed, Price:mixed, PriceNoVAT:string}
     */
    public function pricePart(mixed $rawPrice, mixed $rawPercentage): array
    {
        $percentageValue = (float) rtrim((string) $rawPercentage, '%');

        if ($percentageValue > 0) {
            $price = ((float) $rawPrice) / (1 - ($percentageValue / 100));
            $vat = ($price / 100) * 15; // legacy-calculated, kept for parity of flow

            return [
                'PriceOriginal' => number_format($price, 2, '.', ','),
                'Percentage' => $rawPercentage,
                'Price' => $rawPrice,
                'PriceNoVAT' => number_format($price, 2, '.', ','),
            ];
        }

        $price = (int) $rawPrice;
        $vat = ($price / 100) * 15; // legacy-calculated, kept for parity of flow

        return [
            'PriceOriginal' => number_format($price, 2, '.', ','),
            'Percentage' => $rawPercentage,
            'Price' => $rawPrice,
            'PriceNoVAT' => number_format($price, 2, '.', ','),
        ];
    }

    public function discountExceeded(string|float|int $totalCost, float $taqdeerDiscount): bool
    {
        $parts = explode('  ', (string) $totalCost);
        $totalDis = str_replace('%)', '', str_replace('(', '', $parts[1] ?? '0'));
        $totalDis = ((int) $totalDis) / 100;

        return $totalDis > $taqdeerDiscount;
    }

    /**
     * @return array{DiscountAmount:string,TotalWithDiscountNoVat:string,Vat:string,TotalWithVat:string}
     */
    public function reportTotals(float $totalPrice, float $discountPercent): array
    {
        $discountAmount = ($totalPrice / 100) * $discountPercent;
        $totalWithDiscount = $totalPrice - $discountAmount;
        $vat = ($totalWithDiscount / 100) * 15;
        $totalWithVat = $totalWithDiscount + $vat;

        return [
            'DiscountAmount' => number_format($discountAmount, 2, '.', ','),
            'TotalWithDiscountNoVat' => number_format($totalWithDiscount, 2, '.', ','),
            'Vat' => number_format($vat, 2, '.', ','),
            'TotalWithVat' => number_format($totalWithVat, 2, '.', ','),
        ];
    }

    public function effectiveDiscount(?float $modelDiscount, ?float $makeDiscount): float
    {
        return $modelDiscount ?? $makeDiscount ?? 0.0;
    }
}
