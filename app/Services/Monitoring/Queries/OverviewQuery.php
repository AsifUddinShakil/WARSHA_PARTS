<?php

namespace App\Services\Monitoring\Queries;

use App\Http\Resources\Monitoring\MonitorAlertResource;
use App\Models\Monitoring\MonitorAlert;
use App\Models\Monitoring\MonitorCheckSnapshot;
use App\Models\Monitoring\MonitorCounter;
use App\Services\Monitoring\CheckRegistry;

class OverviewQuery
{
    public function __construct(private readonly CheckRegistry $registry) {}

    /** @return array<string, mixed> */
    public function __invoke(): array
    {
        $latestSnapshots = MonitorCheckSnapshot::query()
            ->whereIn('id', MonitorCheckSnapshot::query()->selectRaw('MAX(id)')->groupBy('check_code'))
            ->get()
            ->keyBy('check_code');

        $checks = [];
        foreach ($this->registry->all() as $check) {
            $snapshot = $latestSnapshots->get($check->code());
            $checks[] = [
                'code' => $check->code(),
                'label_en' => $check->labelEn(),
                'label_ar' => $check->labelAr(),
                'domain' => $check->domain(),
                'total' => $snapshot?->total,
                'last_checked_at' => optional($snapshot?->checked_at)?->toDateTimeString(),
            ];
        }

        $alerts = MonitorAlert::query()->orderByDesc('dt_logged')->get();

        return [
            'checks' => $checks,
            'counters' => MonitorCounter::query()->orderBy('counter_key')->get()
                ->map(fn (MonitorCounter $counter): array => [
                    'counter_key' => $counter->counter_key,
                    'value' => $counter->value,
                    'updated_at' => optional($counter->updated_at)?->toDateTimeString(),
                ])->all(),
            'risks' => MonitorAlertResource::collection($alerts->where('type', 'risk')->values())->resolve(),
            'issues' => MonitorAlertResource::collection($alerts->where('type', 'issue')->values())->resolve(),
            'open_count' => $alerts->where('status', 'open')->count(),
        ];
    }
}
