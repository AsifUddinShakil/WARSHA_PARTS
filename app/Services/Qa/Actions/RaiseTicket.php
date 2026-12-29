<?php

namespace App\Services\Qa\Actions;

use App\Models\Qa\QaTestCase;
use App\Models\Qa\QaTestLog;
use App\Models\Qa\QaTicket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RaiseTicket
{
    /** @param array<string, mixed> $data */
    public function __invoke(QaTestCase $case, array $data, string $actor): QaTicket
    {
        return DB::transaction(function () use ($case, $data, $actor): QaTicket {
            $ticket = QaTicket::query()->create([
                'ticket_id' => (string) Str::uuid(),
                'test_id' => $case->test_id,
                'provider' => 'local',
                'url' => $data['url'],
                'created_by' => $actor,
            ]);

            QaTestLog::query()->create([
                'account' => $actor,
                'method' => 'raiseTicket',
                'payload' => ['case_no' => $case->case_no],
                'ticket_url' => $ticket->url,
                'state' => true,
            ]);

            return $ticket;
        });
    }
}
