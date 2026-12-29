<?php

namespace Tests\Unit\Services\Qa;

use App\Models\Qa\QaTestCase;
use App\Services\Qa\DashboardTreeBuilder;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class DashboardTreeBuilderTest extends TestCase
{
    public function test_it_parses_dash_delimited_view_paths(): void
    {
        $this->assertSame(['Catalog', 'Parts', 'List'], DashboardTreeBuilder::parseView('Catalog - Parts - List'));
        $this->assertSame(['Catalog', 'Parts'], DashboardTreeBuilder::parseView('Catalog -  - Parts - '));
        $this->assertSame([], DashboardTreeBuilder::parseView('   '));
    }

    public function test_it_nests_views_under_products_and_aggregates_counts(): void
    {
        $caseA = new QaTestCase([
            'test_id' => 'case-a',
            'case_no' => 'CASE-1',
            'product' => 'Parts',
            'view' => 'Catalog - List',
            'test' => 'Filter by make',
            'priority' => 'H',
        ]);
        $caseA->runs_count = 3;

        $caseB = new QaTestCase([
            'test_id' => 'case-b',
            'case_no' => 'CASE-2',
            'product' => 'Parts',
            'view' => 'Catalog - Details',
            'test' => 'Open card',
            'priority' => 'M',
        ]);
        $caseB->runs_count = 1;

        $caseC = new QaTestCase([
            'test_id' => 'case-c',
            'case_no' => 'CASE-3',
            'product' => 'Cars',
            'view' => '',
            'test' => 'Import makes',
            'priority' => 'L',
        ]);

        $tree = (new DashboardTreeBuilder)->build(new Collection([$caseA, $caseB, $caseC]));

        $this->assertSame(3, $tree['total_cases']);
        $this->assertSame(4, $tree['total_runs']);
        $this->assertSame(['Cars', 'Parts'], array_column($tree['products'], 'name'));

        $parts = $tree['products'][1];
        $this->assertSame(2, $parts['cases_count']);
        $this->assertSame(4, $parts['runs_count']);
        $this->assertSame(2, $parts['views']['Catalog']['cases_count']);
        $this->assertSame('Filter by make', $parts['views']['Catalog']['children']['List']['cases'][0]['test']);
        $this->assertSame('Open card', $parts['views']['Catalog']['children']['Details']['cases'][0]['test']);

        $cars = $tree['products'][0];
        $this->assertSame('Import makes', $cars['views']['(Uncategorized)']['cases'][0]['test']);
    }
}
