<?php

namespace App\Services\Qa\Actions;

use App\Models\Qa\QaTestCase;
use App\Models\Qa\QaTestLog;
use App\Services\Qa\DashboardTreeBuilder;
use Illuminate\Support\Facades\DB;

class UpdateCase
{
    /** @param array<string, mixed> $data */
    public function __invoke(QaTestCase $case, array $data, string $actor): QaTestCase
    {
        return DB::transaction(function () use ($case, $data, $actor): QaTestCase {
            $before = $case->only(array_keys($data));
            unset($before['updated_at']);

            if (array_key_exists('view', $data)) {
                $data['view_path'] = DashboardTreeBuilder::parseView((string) $data['view']);
            }
            $case->update($data);

            QaTestLog::query()->create([
                'account' => $actor,
                'method' => 'updateTestCase',
                'payload' => ['case_no' => $case->case_no, 'before' => $before, 'after' => $case->only(array_keys($data))],
                'state' => true,
            ]);

            return $case->refresh();
        });
    }
}
