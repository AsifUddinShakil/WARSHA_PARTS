<?php

namespace App\Services\Org;

use App\Models\OrgActivityLog;
use Illuminate\Http\Request;

class OrgActivityLogger
{
    /**
     * One activity row per org request. The table is intentionally separate
     * from api_request_logs so organization usage can be queried and retained
     * independently of the platform request log.
     */
    public function record(
        Request $request,
        string $event,
        string $result,
        ?OrgContext $context = null,
        ?string $serviceKey = null,
        ?int $httpStatus = null,
        ?int $quotaBefore = null,
        ?int $quotaAfter = null,
        array $meta = [],
    ): ?OrgActivityLog {
        try {
            return OrgActivityLog::query()->create([
                'request_id' => (string) ($request->attributes->get('request_id') ?: $request->header('X-Request-Id') ?: ''),
                'idempotency_key' => $event === 'quota_consumed' ? $this->idempotencyKey($request) : null,
                'org_id' => $context?->org->org_id ?? (string) $request->attributes->get('org_id', ''),
                'org_account_email' => $context?->account->email ?? $request->attributes->get('org_account_email'),
                'org_subscription_id' => $context?->subscription->id ?? $request->attributes->get('org_subscription_id'),
                'service_key' => $serviceKey,
                'action' => $request->route()?->getName(),
                'event' => $event,
                'result' => $result,
                'http_status' => $httpStatus,
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'quota_before' => $quotaBefore,
                'quota_after' => $quotaAfter,
                'meta' => $meta ?: null,
                'created_at' => now()->toDateTimeString(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    public function paginateForOrg(string $orgId, array $filters = [], int $perPage = 25, string $pageName = 'page')
    {
        return OrgActivityLog::query()
            ->where('org_id', $orgId)
            ->when(($filters['service_key'] ?? '') !== '', fn ($q) => $q->where('service_key', $filters['service_key']))
            ->when(($filters['event'] ?? '') !== '', fn ($q) => $q->where('event', $filters['event']))
            ->when(($filters['result'] ?? '') !== '', fn ($q) => $q->where('result', $filters['result']))
            ->when(($filters['account'] ?? '') !== '', fn ($q) => $q->where('org_account_email', 'like', '%'.$filters['account'].'%'))
            ->when(($filters['from'] ?? '') !== '', fn ($q) => $q->where('created_at', '>=', $filters['from'].' 00:00:00'))
            ->when(($filters['to'] ?? '') !== '', fn ($q) => $q->where('created_at', '<=', $filters['to'].' 23:59:59'))
            ->orderByDesc('id')
            ->paginate(max(1, min($perPage, 100)), ['*'], $pageName)
            ->withQueryString();
    }

    /**
     * Audit row written from the admin API or panel (no HTTP org context).
     */
    public function administrative(
        string $orgId,
        ?int $subscriptionId,
        string $event,
        string $result = 'success',
        ?string $serviceKey = null,
        array $meta = [],
        ?string $actor = null,
    ): ?OrgActivityLog {
        try {
            return OrgActivityLog::query()->create([
                'request_id' => '',
                'idempotency_key' => null,
                'org_id' => $orgId,
                'org_account_email' => null,
                'org_subscription_id' => $subscriptionId,
                'service_key' => $serviceKey,
                'action' => $actor,
                'event' => $event,
                'result' => $result,
                'http_status' => null,
                'ip' => null,
                'user_agent' => null,
                'quota_before' => null,
                'quota_after' => null,
                'meta' => $meta ?: null,
                'created_at' => now()->toDateTimeString(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    private function idempotencyKey(Request $request): ?string
    {
        $key = trim((string) $request->header('Idempotency-Key', ''));

        if ($key === '') {
            return null;
        }

        return strlen($key) > 100 ? sha1($key) : $key;
    }
}
