<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\ApiService;
use App\Models\Org;
use App\Models\OrgSubscription;
use App\Services\Org\OrgActivityLogger;
use App\Services\Org\OrgQuotaService;
use App\Services\Org\OrgSubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrgSubscriptionAdminApiController extends ResponseController
{
    public function __construct(
        private readonly OrgSubscriptionService $subscriptions,
        private readonly OrgQuotaService $quota,
        private readonly OrgActivityLogger $activity,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));
        $orgId = trim((string) $request->query('org_id', ''));
        $status = (string) $request->query('status', '');
        $expiring = $request->query('expiring');
        $today = now()->toDateString();

        $rows = OrgSubscription::query()
            ->with(['org', 'package'])
            ->withCount('services')
            ->when($orgId !== '', fn ($q) => $q->where('org_id', $orgId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($expiring === '1' || $expiring === 'true', fn ($q) => $q->whereBetween('dt_expire', [$today, now()->addDays(30)->toDateString()]))
            ->when($expiring === '0' || $expiring === 'false', fn ($q) => $q->where('dt_expire', '>', now()->addDays(30)->toDateString()))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($rows);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'org_id' => ['required', 'string', 'max:50', 'exists:orgs,org_id'],
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'dt_start' => ['nullable', 'date'],
            'dt_expire' => ['required', 'date', 'after_or_equal:dt_start'],
            'status' => ['sometimes', 'string', 'in:active,expired,revoked,suspended'],
            'token' => ['sometimes', 'nullable', 'string', 'max:191', 'unique:org_subscriptions,token'],
            'meta' => ['sometimes', 'nullable', 'array'],
        ]);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $org = Org::query()->findOrFail($data['org_id']);
        $subscription = $this->subscriptions->create($org, $data, $actor);

        $this->activity->administrative(
            $org->org_id,
            $subscription->id,
            'subscription_created',
            'success',
            null,
            ['package_id' => $subscription->package_id, 'dt_expire' => optional($subscription->dt_expire)->toDateString()],
            $actor,
        );

        return $this->created($this->subscriptions->payload($subscription), 'Organization subscription created successfully');
    }

    public function show(OrgSubscription $subscription): JsonResponse
    {
        return $this->success($this->subscriptions->payload($subscription));
    }

    public function update(Request $request, OrgSubscription $subscription): JsonResponse
    {
        $data = $request->validate([
            'package_id' => ['sometimes', 'required', 'integer', 'exists:packages,id'],
            'dt_start' => ['sometimes', 'nullable', 'date'],
            'dt_expire' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', 'string', 'in:active,expired,revoked,suspended'],
            'token' => ['sometimes', 'nullable', 'string', 'max:191', 'unique:org_subscriptions,token,'.$subscription->id],
            'meta' => ['sometimes', 'nullable', 'array'],
        ]);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $updated = $this->subscriptions->update($subscription, $data, $actor);

        $this->activity->administrative(
            $updated->org_id,
            $updated->id,
            'subscription_updated',
            'success',
            null,
            ['fields' => array_keys($data)],
            $actor,
        );

        return $this->success($this->subscriptions->payload($updated), 'Organization subscription updated successfully');
    }

    public function destroy(Request $request, OrgSubscription $subscription): JsonResponse
    {
        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $revoked = $this->subscriptions->revoke($subscription, $actor);

        $this->activity->administrative($revoked->org_id, $revoked->id, 'subscription_revoked', 'success', null, [], $actor);

        return $this->success($this->subscriptions->payload($revoked), 'Organization subscription revoked successfully');
    }

    public function renew(Request $request, OrgSubscription $subscription): JsonResponse
    {
        $data = $request->validate([
            'package_id' => ['sometimes', 'integer', 'exists:packages,id'],
            'dt_start' => ['sometimes', 'nullable', 'date'],
            'dt_expire' => ['sometimes', 'date', 'after_or_equal:dt_start'],
        ]);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $renewed = $this->subscriptions->renew($subscription, $data, $actor);

        $this->activity->administrative(
            $renewed->org_id,
            $renewed->id,
            'subscription_renewed',
            'success',
            null,
            ['previous_id' => $subscription->id, 'dt_expire' => optional($renewed->dt_expire)->toDateString()],
            $actor,
        );

        return $this->created($this->subscriptions->payload($renewed), 'Organization subscription renewed successfully');
    }

    public function revoke(Request $request, OrgSubscription $subscription): JsonResponse
    {
        return $this->destroy($request, $subscription);
    }

    public function rotateToken(Request $request, OrgSubscription $subscription): JsonResponse
    {
        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $rotated = $this->subscriptions->rotateToken($subscription, $actor);

        $this->activity->administrative($rotated->org_id, $rotated->id, 'token_rotated', 'success', null, [], $actor);

        return $this->success($this->subscriptions->payload($rotated), 'Organization token rotated successfully');
    }

    public function services(OrgSubscription $subscription): JsonResponse
    {
        return $this->success([
            'subscription_id' => $subscription->id,
            'services' => $this->quota->summary($subscription->id),
        ]);
    }

    public function updateService(Request $request, OrgSubscription $subscription, string $serviceKey): JsonResponse
    {
        abort_unless(
            ApiService::query()->whereKey($serviceKey)->exists(),
            404,
            'Service not found',
        );

        $data = $request->validate([
            'quota_total' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'counts_against_quota' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', 'in:active,inactive,suspended'],
            'dt_start' => ['sometimes', 'nullable', 'date'],
            'dt_expire' => ['sometimes', 'nullable', 'date'],
            'reset_used' => ['sometimes', 'boolean'],
        ]);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $row = $this->subscriptions->setServiceQuota($subscription, $serviceKey, $data, $actor);

        $this->activity->administrative(
            $subscription->org_id,
            $subscription->id,
            'quota_updated',
            'success',
            $serviceKey,
            ['quota_total' => $row->quota_total, 'quota_used' => $row->quota_used],
            $actor,
        );

        return $this->success([
            'service_key' => $row->service_key,
            'quota_total' => $row->quota_total,
            'quota_used' => (int) $row->quota_used,
            'quota_remaining' => $row->remaining(),
            'counts_against_quota' => (bool) $row->counts_against_quota,
            'status' => $row->status,
        ], 'Service quota updated successfully');
    }

    public function resetService(Request $request, OrgSubscription $subscription, string $serviceKey): JsonResponse
    {
        $row = \App\Models\OrgSubscriptionService::query()
            ->where('org_subscription_id', $subscription->id)
            ->where('service_key', $serviceKey)
            ->firstOrFail();

        $this->quota->resetUsage($row);

        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $this->activity->administrative($subscription->org_id, $subscription->id, 'quota_reset', 'success', $serviceKey, [], $actor);

        return $this->success($this->quota->summary($subscription->id), 'Service quota usage reset successfully');
    }

    public function resetAll(Request $request, OrgSubscription $subscription): JsonResponse
    {
        $actor = (string) $request->attributes->get('admin_user', 'admin');
        $count = $this->subscriptions->resetAllUsage($subscription, $actor);

        $this->activity->administrative($subscription->org_id, $subscription->id, 'quota_reset', 'success', null, ['services' => $count], $actor);

        return $this->success($this->quota->summary($subscription->id), 'All service quotas reset successfully');
    }

    public function activity(Request $request, OrgSubscription $subscription): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));

        $rows = $this->activity->paginateForOrg($subscription->org_id, [
            'event' => $request->query('event', ''),
            'result' => $request->query('result', ''),
            'service_key' => $request->query('service_key', ''),
            'from' => $request->query('from', ''),
            'to' => $request->query('to', ''),
        ], $perPage);

        return $this->paginated($rows);
    }
}
