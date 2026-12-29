<?php

namespace App\Services\Qa\Actions;

use App\Models\Qa\QaTestCase;
use App\Models\Qa\QaTestLog;
use App\Models\Qa\QaTestRun;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class RecordTestRun
{
    /** @param array<string, mixed> $data */
    public function __invoke(QaTestCase $case, array $data, string $actor, ?UploadedFile $evidence = null): QaTestRun
    {
        return DB::transaction(function () use ($case, $data, $actor, $evidence): QaTestRun {
            $fileName = null;
            if ($evidence !== null) {
                $fileName = basename($evidence->store('qa-evidence', 'public'));
            }

            $run = $case->runs()->create([
                'is_passed' => (bool) $data['is_passed'],
                'remark' => $data['remark'] ?? null,
                'tester' => $actor,
                'file_name' => $fileName,
                'vid_url' => $data['vid_url'] ?? null,
                'created_by' => $actor,
            ]);

            QaTestLog::query()->create([
                'account' => $actor,
                'method' => 'addTest',
                'payload' => [
                    'case_no' => $case->case_no,
                    'is_passed' => $run->is_passed,
                    'file_name' => $fileName,
                ],
                'state' => true,
            ]);

            return $run;
        });
    }
}
