<?php

namespace App\Http\Controllers\Api\Monitoring;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\Monitoring\RunCheckRequest;
use App\Http\Requests\Monitoring\StoreAlertRequest;
use App\Http\Resources\Monitoring\MonitorAlertResource;
use App\Http\Resources\Monitoring\MonitoringOverviewResource;
use App\Models\Monitoring\MonitorAlert;
use App\Models\Monitoring\MonitorCounter;
use App\Services\Monitoring\Actions\ResolveAlert;
use App\Services\Monitoring\Actions\RunCheck;
use App\Services\Monitoring\CheckRegistry;
use App\Services\Monitoring\Queries\CheckSampleQuery;
use App\Services\Monitoring\Queries\OverviewQuery;
use App\Services\Monitoring\Queries\RisksIssuesQuery;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MonitoringController extends ResponseController
{
    public function __construct(
        private readonly ActorResolver $actorResolver,
        private readonly CheckRegistry $registry,
        private readonly OverviewQuery $overviewQuery,
        private readonly CheckSampleQuery $sampleQuery,
        private readonly RisksIssuesQuery $risksIssuesQuery,
        private readonly RunCheck $runCheck,
        private readonly ResolveAlert $resolveAlert,
    ) {}

    public function overview(): JsonResponse
    {
        return $this->success((new MonitoringOverviewResource(($this->overviewQuery)()))->resolve(), 'Monitoring overview fetched successfully');
    }

    public function checks(): JsonResponse
    {
        $checks = array_map(fn ($check): array => [
            'code' => $check->code(),
            'label_en' => $check->labelEn(),
            'label_ar' => $check->labelAr(),
            'domain' => $check->domain(),
        ], $this->registry->all());

        return $this->success($checks, 'Monitoring checks fetched successfully');
    }

    public function sample(string $code, Request $request): JsonResponse
    {
        try {
            $result = ($this->sampleQuery)($code, $request->query());
        } catch (\InvalidArgumentException) {
            return $this->notFound('Monitoring check not found');
        }

        return $this->success($result, 'Check sample fetched successfully');
    }

    public function run(string $code, RunCheckRequest $request): JsonResponse
    {
        try {
            $snapshot = ($this->runCheck)($code, $this->actorResolver->requireEmail($request), $request->query());
        } catch (\InvalidArgumentException) {
            return $this->notFound('Monitoring check not found');
        }

        return $this->created([
            'check_code' => $snapshot->check_code,
            'total' => $snapshot->total,
            'sample' => $snapshot->sample,
            'checked_by' => $snapshot->checked_by ?? 'system',
            'checked_at' => optional($snapshot->checked_at)?->toDateTimeString(),
        ], 'Monitoring check completed');
    }

    public function risksIssues(Request $request): JsonResponse
    {
        $result = ($this->risksIssuesQuery)($request->query('type'), $request->query('status'));

        return $this->success($result, 'Risks and issues fetched successfully');
    }

    public function storeAlert(StoreAlertRequest $request): JsonResponse
    {
        $data = $request->validated();
        $alert = MonitorAlert::query()->create([
            'alert_id' => (string) Str::uuid(),
            'service' => $data['service'],
            'type' => $data['type'],
            'priority' => $data['priority'] ?? 'M',
            'status' => 'open',
            'dt_logged' => now(),
            'created_by' => $this->actorResolver->requireEmail($request),
        ]);

        return $this->created((new MonitorAlertResource($alert))->resolve(), 'Alert created successfully');
    }

    public function resolveAlert(MonitorAlert $alert, Request $request): JsonResponse
    {
        $alert = ($this->resolveAlert)(
            $alert,
            $this->actorResolver->requireEmail($request),
            $request->boolean('is_resolved', true)
        );

        return $this->success((new MonitorAlertResource($alert))->resolve(), 'Alert updated successfully');
    }

    public function counters(): JsonResponse
    {
        $counters = MonitorCounter::query()->orderBy('counter_key')->get()
            ->map(fn (MonitorCounter $counter): array => [
                'counter_key' => $counter->counter_key,
                'value' => $counter->value,
                'updated_at' => optional($counter->updated_at)?->toDateTimeString(),
            ])->values()->all();

        return $this->success($counters, 'Monitoring counters fetched successfully');
    }
}
