<?php

namespace App\Services\Monitoring\Actions;

use App\Models\Monitoring\MonitorCheckSnapshot;
use App\Services\Monitoring\CheckRegistry;
use Illuminate\Support\Facades\DB;

class RunCheck
{
    public function __construct(private readonly CheckRegistry $registry) {}

    /** @param array<string, mixed> $filters */
    public function __invoke(string $code, string $actor, array $filters = []): MonitorCheckSnapshot
    {
        $check = $this->registry->get($code);

        return DB::transaction(function () use ($check, $actor, $filters): MonitorCheckSnapshot {
            return MonitorCheckSnapshot::query()->create([
                'check_code' => $check->code(),
                'total' => $check->total($filters),
                'sample' => $check->sample($filters),
                'checked_by' => $actor,
                'checked_at' => now(),
            ]);
        });
    }
}
