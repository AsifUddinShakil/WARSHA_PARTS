<?php

namespace App\Services\Qa\Queries;

use App\Models\Qa\QaTestCase;
use App\Services\Qa\DashboardTreeBuilder;
use Illuminate\Pagination\LengthAwarePaginator;

class QaViewSummaryQuery
{
    /**
     * Aggregates QA cases and runs by product and top-level view for the QA dashboard table.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function __invoke(array $filters = []): array
    {
        $perPage = max(1, min((int) ($filters['per_page'] ?? 10), 100));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $product = trim((string) ($filters['product'] ?? ''));
        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));
        $buckets = range(2, 10);

        $cases = QaTestCase::query()
            ->when($product !== '', fn ($query) => $query->where('product', $product))
            ->when($from !== '', fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->withCount(['runs' => function ($query) use ($from, $to): void {
                if ($from !== '') {
                    $query->whereDate('created_at', '>=', $from);
                }
                if ($to !== '') {
                    $query->whereDate('created_at', '<=', $to);
                }
            }])
            ->get(['test_id', 'product', 'view', 'view_path', 'created_at']);

        $groups = [];
        foreach ($cases as $case) {
            $path = is_array($case->view_path) && $case->view_path !== []
                ? $case->view_path
                : DashboardTreeBuilder::parseView((string) $case->view);
            $viewName = $path[0] ?? '(Uncategorized)';
            $key = $case->product."\0".$viewName;

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'product' => (string) $case->product,
                    'view' => $viewName,
                    'cases_count' => 0,
                    'tests_count' => 0,
                    'subviews' => [],
                    'buckets' => array_fill_keys($buckets, 0),
                ];
            }

            $runs = (int) $case->runs_count;
            $groups[$key]['cases_count']++;
            $groups[$key]['tests_count'] += $runs;
            $groups[$key]['subviews'][implode(' - ', array_slice($path, 1))] = true;

            if ($runs >= 2 && $runs <= 10) {
                $groups[$key]['buckets'][$runs]++;
            }
        }

        $rows = [];
        foreach ($groups as $group) {
            $peak = max($group['buckets']) ?: 1;
            $rows[] = [
                'product' => $group['product'],
                'view' => $group['view'],
                'subviews_count' => count($group['subviews']),
                'cases_count' => $group['cases_count'],
                'tests_count' => $group['tests_count'],
                'test_count_intensity' => array_map(
                    fn (int $count): float => round(max(0.1, $count / $peak), 1),
                    $group['buckets'],
                ),
            ];
        }

        usort($rows, fn (array $left, array $right): int => [$left['product'], $left['view']] <=> [$right['product'], $right['view']]);

        $total = count($rows);
        $appends = $filters;
        unset($appends['page']);
        $paginator = new LengthAwarePaginator(
            array_slice($rows, ($page - 1) * $perPage, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => url('/admin/qa')],
        )->appends($appends);

        return [
            'rows' => $paginator,
            'total_views' => $total,
            'total_cases' => $cases->count(),
            'total_tests' => (int) $cases->sum('runs_count'),
            'test_count_buckets' => $buckets,
        ];
    }
}
