<?php

namespace App\Services\Monitoring\Queries;

use App\Http\Resources\Monitoring\MonitorAlertResource;
use App\Models\Monitoring\MonitorAlert;
use Illuminate\Database\Eloquent\Collection;

class RisksIssuesQuery
{
    /** @return array<int, array<string, mixed>> */
    public function __invoke(?string $type = null, ?string $status = null): array
    {
        $alerts = MonitorAlert::query()
            ->when($type !== null && $type !== '', fn ($query) => $query->where('type', $type))
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('dt_logged')
            ->get();

        return $alerts->groupBy('type')->map(fn (Collection $group, string $groupType): array => [
            'type' => $groupType,
            'list' => MonitorAlertResource::collection($group->values())->resolve(),
        ])->values()->all();
    }
}
