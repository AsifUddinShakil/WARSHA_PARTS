<?php

namespace App\Services\Org;

use App\Models\ApiService;
use App\Models\OrgActivityLog;
use App\Models\OrgSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrgQuotaService
{
    public function serviceKeyFor(Request $request): ?string
    {
        $route = $request->route()?->getName();
        if (! $route) {
            return null;
        }

        $map = (array) config('org.quota_service_map', []);

        return array_key_exists($route, $map)
            ? $map[$route]
            : ApiService::query()->where('route_name', $route)->value('service_key');
    }

    public function consumesQuota(Request $request): bool
    {
        return in_array($request->route()?->getName(), (array) config('org.quota_routes', []), true);
    }

    /**
     * Read-only access still requires the service to be granted on the
     * subscription. It never reserves a unit.
     */
    public function hasService(OrgContext $context, string $serviceKey): bool
    {
        return OrgSubscriptionService::query()
            ->where('org_subscription_id', $context->subscription->id)
            ->where('service_key', $serviceKey)
            ->where('status', 'active')
            ->exists();
    }

    /**
     * Return a previously stored successful response for an Idempotency-Key,
     * so a retried write is not executed twice.
     *
     * @return array{status: int, body: string}|null
     */
    public function replay(OrgContext $context, string $serviceKey, ?string $idempotencyKey): ?array
    {
        if ($idempotencyKey === null || $idempotencyKey === '') {
            return null;
        }

        $row = OrgActivityLog::query()
            ->where('org_id', $context->org->org_id)
            ->where('service_key', $serviceKey)
            ->where('idempotency_key', $idempotencyKey)
            ->where('event', 'quota_consumed')
            ->where('result', 'success')
            ->orderByDesc('id')
            ->first();

        $meta = $row?->meta;

        if (! is_array($meta)) {
            return null;
        }

        $body = $meta['response_body'] ?? null;

        if (! is_string($body) || $body === '') {
            return null;
        }

        return [
            'status' => (int) ($meta['response_status'] ?? 200),
            'body' => $body,
        ];
    }

    /**
     * Atomically reserve one unit. Only successful requests keep the unit;
     * the middleware refunds it on any 4xx/5xx or exception.
     *
     * @return array{allowed: bool, code?: string, message?: string, row_id?: int, before?: int, after?: int, idempotent?: bool}
     */
    public function reserve(OrgContext $context, string $serviceKey, ?string $idempotencyKey = null): array
    {
        return DB::transaction(function () use ($context, $serviceKey, $idempotencyKey) {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $already = OrgActivityLog::query()
                    ->where('org_id', $context->org->org_id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->where('event', 'quota_consumed')
                    ->where('result', 'success')
                    ->exists();

                if ($already) {
                    return ['allowed' => true, 'idempotent' => true];
                }
            }

            $row = OrgSubscriptionService::query()
                ->where('org_subscription_id', $context->subscription->id)
                ->where('service_key', $serviceKey)
                ->lockForUpdate()
                ->first();

            if (! $row || $row->status !== 'active') {
                return [
                    'allowed' => false,
                    'code' => 'ORG_SERVICE_NOT_GRANTED',
                    'message' => (string) config('org.messages.service_not_granted'),
                ];
            }

            if (! $row->counts_against_quota) {
                return ['allowed' => true, 'row_id' => $row->id];
            }

            if ($row->quota_total !== null && $row->quota_used >= $row->quota_total) {
                return [
                    'allowed' => false,
                    'code' => 'ORG_QUOTA_EXHAUSTED',
                    'message' => (string) config('org.messages.quota'),
                ];
            }

            $before = (int) $row->quota_used;
            $row->quota_used = $before + 1;
            $row->updated_at = now()->toDateTimeString();
            $row->save();

            return [
                'allowed' => true,
                'row_id' => $row->id,
                'before' => $before,
                'after' => (int) $row->quota_used,
            ];
        });
    }

    public function refund(OrgContext $context): void
    {
        if (! $context->quotaReserved || ! $context->quotaRowId) {
            return;
        }

        DB::transaction(function () use ($context) {
            $row = OrgSubscriptionService::query()->lockForUpdate()->find($context->quotaRowId);

            if ($row && $row->quota_used > 0) {
                $row->quota_used = (int) $row->quota_used - 1;
                $row->updated_at = now()->toDateTimeString();
                $row->save();
            }
        });

        $context->quotaAfter = $context->quotaBefore;
        $context->quotaReserved = false;
    }

    public function resetUsage(OrgSubscriptionService $row): OrgSubscriptionService
    {
        $row->quota_used = 0;
        $row->updated_at = now()->toDateTimeString();
        $row->save();

        return $row->refresh();
    }

    /** @return array<string, array<string, mixed>> keyed by service_key */
    public function summary(int $subscriptionId): array
    {
        return OrgSubscriptionService::query()
            ->where('org_subscription_id', $subscriptionId)
            ->orderBy('service_key')
            ->get()
            ->keyBy('service_key')
            ->map(fn (OrgSubscriptionService $row) => [
                'service_key' => $row->service_key,
                'quota_total' => $row->quota_total,
                'quota_used' => (int) $row->quota_used,
                'quota_remaining' => $row->remaining(),
                'counts_against_quota' => (bool) $row->counts_against_quota,
                'status' => $row->status,
                'dt_start' => optional($row->dt_start)->toDateString(),
                'dt_expire' => optional($row->dt_expire)->toDateString(),
            ])
            ->all();
    }
}
