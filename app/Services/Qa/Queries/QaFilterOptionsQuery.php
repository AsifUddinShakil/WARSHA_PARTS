<?php

namespace App\Services\Qa\Queries;

use App\Models\Qa\QaTestCase;
use App\Services\Qa\DashboardTreeBuilder;

class QaFilterOptionsQuery
{
    /** @return array<string, list<string>> */
    public function __invoke(): array
    {
        $products = QaTestCase::query()
            ->select('product')
            ->distinct()
            ->orderBy('product')
            ->pluck('product')
            ->values()
            ->all();

        $releases = QaTestCase::query()
            ->select('release_version')
            ->distinct()
            ->whereNotNull('release_version')
            ->where('release_version', '<>', '')
            ->orderBy('release_version')
            ->pluck('release_version')
            ->values()
            ->all();

        $views = QaTestCase::query()
            ->select('view')
            ->distinct()
            ->orderBy('view')
            ->pluck('view')
            ->values()
            ->map(fn (string $view): string => DashboardTreeBuilder::parseView($view)[0] ?? $view)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'products' => $products,
            'releases' => $releases,
            'views' => $views,
        ];
    }
}
