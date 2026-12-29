<?php

namespace App\Services\Qa\Actions;

use App\Models\Qa\QaTestCase;
use App\Services\Qa\CaseNumberGenerator;
use Illuminate\Support\Facades\DB;

class ResolveCaseNumber
{
    public function __construct(private readonly CaseNumberGenerator $caseNumberGenerator) {}

    public function __invoke(QaTestCase $case, string $actor): QaTestCase
    {
        return DB::transaction(function () use ($case): QaTestCase {
            if ($case->case_no === null) {
                $case->update(['case_no' => $this->caseNumberGenerator->generate((string) $case->product, (string) $case->created_at->toDateString())]);
            }

            return $case->refresh();
        });
    }
}
