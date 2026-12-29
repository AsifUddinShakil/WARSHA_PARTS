<?php

namespace App\Services\Qa;

use App\Models\Qa\QaTestCase;
use Illuminate\Support\Collection;

class DashboardTreeBuilder
{
    /** @return list<string> */
    public static function parseView(string $view): array
    {
        return array_values(array_filter(
            array_map('trim', explode(' - ', $view)),
            fn (string $segment): bool => $segment !== ''
        ));
    }

    /**
     * @param  Collection<int, QaTestCase>  $cases
     * @return array<string, mixed>
     */
    public function build(Collection $cases): array
    {
        $tree = [];
        $totalCases = 0;
        $totalRuns = 0;

        foreach ($cases as $case) {
            $totalCases++;
            $runs = (int) ($case->runs_count ?? 0);
            $totalRuns += $runs;
            $path = is_array($case->view_path) && $case->view_path !== [] ? $case->view_path : self::parseView((string) $case->view);

            $product = (string) $case->product;
            $tree[$product] ??= ['name' => $product, 'cases_count' => 0, 'runs_count' => 0, 'views' => []];
            $tree[$product]['cases_count']++;
            $tree[$product]['runs_count'] += $runs;

            $caseRow = [
                'test_id' => $case->test_id,
                'case_no' => $case->case_no,
                'test' => $case->test,
                'priority' => $case->priority,
                'runs_count' => $runs,
            ];

            if ($path === []) {
                $tree[$product]['views']['(Uncategorized)'] ??= [
                    'name' => '(Uncategorized)',
                    'cases_count' => 0,
                    'runs_count' => 0,
                    'children' => [],
                    'cases' => [],
                ];
                $tree[$product]['views']['(Uncategorized)']['cases_count']++;
                $tree[$product]['views']['(Uncategorized)']['runs_count'] += $runs;
                $tree[$product]['views']['(Uncategorized)']['cases'][] = $caseRow;

                continue;
            }

            $node = &$tree[$product]['views'];
            $last = array_key_last($path);
            foreach ($path as $index => $segment) {
                $node[$segment] ??= [
                    'name' => $segment,
                    'cases_count' => 0,
                    'runs_count' => 0,
                    'children' => [],
                    'cases' => [],
                ];
                $node[$segment]['cases_count']++;
                $node[$segment]['runs_count'] += $runs;

                if ($index === $last) {
                    $node[$segment]['cases'][] = $caseRow;
                } else {
                    $node = &$node[$segment]['children'];
                }
            }
            unset($node);
        }

        ksort($tree);

        return [
            'total_cases' => $totalCases,
            'total_runs' => $totalRuns,
            'products' => array_values($tree),
        ];
    }
}
