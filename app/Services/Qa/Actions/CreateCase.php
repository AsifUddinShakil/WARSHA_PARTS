<?php

namespace App\Services\Qa\Actions;

use App\Models\Qa\QaTestCase;
use App\Models\Qa\QaTestLog;
use App\Services\Qa\CaseNumberGenerator;
use App\Services\Qa\DashboardTreeBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCase
{
    public function __construct(
        private readonly CaseNumberGenerator $caseNumberGenerator,
    ) {}

    /** @param array<string, mixed> $data */
    public function __invoke(array $data, string $actor): QaTestCase
    {
        return DB::transaction(function () use ($data, $actor): QaTestCase {
            $case = QaTestCase::query()->create([
                'test_id' => (string) Str::uuid(),
                'case_no' => $this->caseNumberGenerator->generate((string) $data['product']),
                'product' => $data['product'],
                'view' => $data['view'],
                'view_path' => DashboardTreeBuilder::parseView((string) $data['view']),
                'feature_name' => $data['feature_name'] ?? null,
                'feature_url' => $data['feature_url'] ?? null,
                'test' => $data['test'],
                'steps' => $data['steps'] ?? null,
                'expected' => $data['expected'] ?? null,
                'release_version' => $data['release_version'] ?? null,
                'priority' => $data['priority'] ?? 'M',
                'created_by' => $actor,
            ]);

            QaTestLog::query()->create([
                'account' => $actor,
                'method' => 'addTestCase',
                'payload' => ['case_no' => $case->case_no, 'product' => $case->product, 'test' => $case->test],
                'state' => true,
            ]);

            return $case;
        });
    }
}
