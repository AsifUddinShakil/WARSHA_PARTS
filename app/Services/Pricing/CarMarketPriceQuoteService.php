<?php

namespace App\Services\Pricing;

use App\Models\CarMarketPrice;
use App\Models\CarVariant;
use App\Models\ScbTransaction;
use App\Models\ScbUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CarMarketPriceQuoteService
{
    public function __construct(private readonly CarMarketPriceCalculator $calculator) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<int, array<string, mixed>>
     */
    public function quote(array $input): array
    {
        $account = (string) $input['Account'];
        $carId = (string) $input['Car_Id'];
        $year = array_key_exists('Year', $input) && $input['Year'] !== null && $input['Year'] !== '' ? (int) $input['Year'] : null;
        $condAccidentK = (string) $input['condAccident'];
        $condMilageK = (string) $input['condMilage'];
        $condStatusK = (string) $input['condStatus'];
        $regionK = (string) $input['region'];

        $result = DB::transaction(function () use ($account, $carId, $year, $condAccidentK, $condMilageK, $condStatusK, $regionK): array {
            $user = ScbUser::query()->where('email', $account)->lockForUpdate()->first();
            if (! $user || (int) $user->quota_pricing <= 0) {
                return ['error' => 'no_balance'];
            }

            $variant = CarVariant::query()
                ->with(['carModel.make.valuationSetting', 'carModel.make.regionFactors', 'carModel.make.conditionFactors'])
                ->where('car_id', $carId)
                ->where('is_active', true)
                ->first();

            $make = $variant?->carModel?->make;
            $makeName = (string) ($make?->name_en ?? '');
            $modelName = trim((string) ($variant?->carModel?->name_en ?? '').' '.(string) ($variant?->carModel?->class ?? ''));

            $accidentCode = $this->calculator->accidentConditionCode($condAccidentK);
            $regionCode = $this->calculator->regionCode($regionK);
            $accidentFactor = (float) ($make?->conditionFactors?->firstWhere('condition_code', $accidentCode)?->factor ?? 0);
            $regionFactor = (float) ($make?->regionFactors?->firstWhere('region_code', $regionCode)?->factor ?? 0);
            $mileageFactor = $this->calculator->mileageFactor($condMilageK);
            $statusFactor = $this->calculator->statusFactor($condStatusK);

            // Legacy side effect: create pricing transaction before result resolution.
            $tx = ScbTransaction::query()->create([
                'email' => $account,
                'type' => 'Pricing',
                'units' => 1,
                'date' => now(),
            ]);
            $requestNumber = $tx->getKey();

            $prices = collect();
            if ($variant) {
                $pricesQuery = CarMarketPrice::query()->where('car_id', $carId);
                if ($year !== null) {
                    $pricesQuery->where('year', $year);
                }
                $prices = $pricesQuery->orderByDesc('priced_at')->orderByDesc('id')->get();
            }

            $rows = [];
            if ($prices->isNotEmpty()) {
                foreach ($prices as $priceRow) {
                    $price = $this->calculator->calculate((float) $priceRow->price_amount, $accidentFactor, $mileageFactor, $statusFactor, $regionFactor);
                    $remark = $this->calculator->formatRemark($requestNumber, $carId, $makeName, $modelName, $condAccidentK, $condMilageK, $condStatusK, $regionK, $priceRow->year);

                    // Legacy updated the same transaction row for each price row.
                    $tx->forceFill([
                        'price' => $price,
                        'remark' => $remark,
                    ])->save();

                    $rows[] = [
                        'car' => $carId,
                        'carMake' => $makeName,
                        'carModel' => $modelName,
                        'condAccident' => $condAccidentK,
                        'condMileage' => $condMilageK,
                        'condStatus' => $condStatusK,
                        'dtPriced' => optional($priceRow->priced_at)?->toDateTimeString(),
                        'Price' => $price,
                        'region' => $regionK,
                        'requestNo' => $requestNumber,
                        'userId' => $account,
                        'Year' => $priceRow->year,
                    ];
                }
            }

            // Legacy side effect: quota decremented after pricing attempt (including not-found case).
            $user->forceFill([
                'quota_pricing' => (int) $user->quota_pricing - 1,
            ])->save();

            if ($rows === []) {
                return ['error' => 'not_found'];
            }

            return ['rows' => $rows];
        });

        if (($result['error'] ?? null) === 'no_balance') {
            throw ValidationException::withMessages([
                'Account' => ['No Balance...'],
            ]);
        }

        if (($result['error'] ?? null) === 'not_found') {
            throw ValidationException::withMessages([
                'Car_Id' => ['Car Not Found...'],
            ]);
        }

        return $result['rows'];
    }
}
