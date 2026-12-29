<?php

namespace App\Services\Monitoring\Checks;

use App\Models\Part;

class PartsWithoutDescription implements MonitorCheck
{
    public function code(): string
    {
        return 'parts_without_description';
    }

    public function labelEn(): string
    {
        return 'Parts without description';
    }

    public function labelAr(): string
    {
        return 'قطع بدون وصف';
    }

    public function domain(): string
    {
        return 'parts';
    }

    /** @param array<string, mixed> $filters @return list<array<string, mixed>> */
    public function sample(array $filters = [], int $limit = 50): array
    {
        return $this->query()->limit($limit)->get(['part_number', 'card_id', 'name_en', 'name_ar'])
            ->map(fn (Part $part): array => $part->only(['part_number', 'card_id', 'name_en', 'name_ar']))
            ->all();
    }

    /** @param array<string, mixed> $filters */
    public function total(array $filters = []): int
    {
        return $this->query()->count();
    }

    private function query()
    {
        return Part::query()->whereNull('name_en')->whereNull('name_ar')->orderBy('part_number');
    }
}
