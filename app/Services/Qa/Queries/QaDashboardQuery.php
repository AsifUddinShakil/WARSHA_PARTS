<?php

namespace App\Services\Qa\Queries;

use App\Models\Qa\QaTestCase;
use App\Services\Qa\DashboardTreeBuilder;

class QaDashboardQuery
{
    public function __construct(private readonly DashboardTreeBuilder $builder) {}

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    public function __invoke(array $filters = []): array
    {
        $cases = QaTestCase::query()
            ->when(($filters['product'] ?? '') !== '', fn ($query) => $query->where('product', $filters['product']))
            ->when(($filters['from'] ?? '') !== '', fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(($filters['to'] ?? '') !== '', fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->withCount('runs')
            ->orderBy('product')
            ->orderBy('view')
            ->orderBy('test')
            ->get();

        $tree = $this->builder->build($cases);

        return $tree + ['products_list' => $cases->pluck('product')->unique()->values()->all()];
    }
}
