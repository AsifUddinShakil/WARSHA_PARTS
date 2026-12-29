<?php

namespace App\Services\Qa\Actions;

use App\Models\Qa\QaTestCase;
use App\Models\Qa\QaTestLog;
use Illuminate\Support\Facades\DB;

class DeleteCase
{
    public function __invoke(QaTestCase $case, string $actor): void
    {
        DB::transaction(function () use ($case, $actor): void {
            $caseNo = $case->case_no;
            $case->runs()->delete();
            $case->tickets()->delete();
            $case->delete();

            QaTestLog::query()->create([
                'account' => $actor,
                'method' => 'deleteTest',
                'payload' => ['case_no' => $caseNo],
                'state' => true,
            ]);
        });
    }
}
