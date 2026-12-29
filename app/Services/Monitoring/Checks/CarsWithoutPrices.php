<?php

namespace App\Services\Monitoring\Checks;

use App\Models\CarVariant;

class CarsWithoutPrices implements MonitorCheck
{
    public function code(): string
    {
        return 'cars_without_prices';
    }

    public function labelEn(): string
    {
        return 'Car variants without market prices';
    }

    public function labelAr(): string
    {
        return 'فئات سيارات بدون أسعار سوق';
    }

    public function domain(): string
    {
        return 'cars';
    }

    /** @param array<string, mixed> $filters @return list<array<string, mixed>> */
    public function sample(array $filters = [], int $limit = 50): array
    {
        return $this->query()->with('carModel:id,model_id,name_en')
            ->limit($limit)->get(['car_id', 'model_id', 'year_from', 'year_to'])
            ->map(fn (CarVariant $variant): array => [
                'car_id' => $variant->car_id,
                'model_id' => $variant->model_id,
                'model_name_en' => $variant->carModel?->name_en,
                'year_from' => $variant->year_from,
                'year_to' => $variant->year_to,
            ])
            ->all();
    }

    /** @param array<string, mixed> $filters */
    public function total(array $filters = []): int
    {
        return $this->query()->count();
    }

    private function query()
    {
        return CarVariant::query()->doesntHave('marketPrices')->orderBy('car_id');
    }
}
