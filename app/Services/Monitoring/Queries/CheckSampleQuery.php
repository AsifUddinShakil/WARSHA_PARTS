<?php

namespace App\Services\Monitoring\Queries;

use App\Services\Monitoring\CheckRegistry;

class CheckSampleQuery
{
    public function __construct(private readonly CheckRegistry $registry) {}

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    public function __invoke(string $code, array $filters = []): array
    {
        $check = $this->registry->get($code);
        $limit = max(1, min((int) ($filters['limit'] ?? 50), 100));

        return [
            'code' => $check->code(),
            'label_en' => $check->labelEn(),
            'label_ar' => $check->labelAr(),
            'domain' => $check->domain(),
            'total' => $check->total($filters),
            'sample' => $check->sample($filters, $limit),
        ];
    }
}
