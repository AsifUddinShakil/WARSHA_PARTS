<?php

namespace App\Services\Monitoring\Actions;

use App\Models\Monitoring\MonitorAlert;
use Illuminate\Support\Facades\DB;

class ResolveAlert
{
    public function __invoke(MonitorAlert $alert, string $actor, bool $resolved = true): MonitorAlert
    {
        return DB::transaction(function () use ($alert, $actor, $resolved): MonitorAlert {
            $alert->update([
                'status' => $resolved ? 'resolved' : 'open',
                'dt_resolved' => $resolved ? now() : null,
                'resolved_by' => $resolved ? $actor : null,
            ]);

            return $alert->refresh();
        });
    }
}
