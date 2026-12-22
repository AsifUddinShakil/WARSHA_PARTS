<?php

namespace App\Services\Org;

use App\Models\ApiService;
use App\Models\Org;
use App\Models\OrgSubscription;
use App\Models\OrgSubscriptionService as OrgSubscriptionServiceRow;
use App\Models\Package;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrgSubscriptionService
{
    public function history(Org $org, int $perPage = 25): LengthAwarePaginator
    {
        return OrgSubscription::query()
            ->with('package')
            ->where('org_id', $org->org_id)
            ->orderByDesc('id')
            ->paginate(max(1, min($perPage, 100)))
            ->withQueryString();
    }

    public function find(int $id): OrgSubscription
    {
        return OrgSubscription::query()->with(['package', 'org'])->findOrFail($id);
    }

    public function currentFor(Org $org): ?OrgSubscription
    {
        return $org->currentSubscription();
    }

    /**
     * Create a new subscription, expire any other active one, and snapshot
     * the package's per-service quotas.
     */
    public function create(Org $org, array $data, string $actor): OrgSubscription
    {
        $package = Package::query()->findOrFail($data['package_id']);

        return DB::transaction(function () use ($org, $data, $actor, $package) {
            OrgSubscription::query()
                ->where('org_id', $org->org_id)
                ->where('status', 'active')
                ->update(['status' => 'expired', 'updated_at' => now()->toDateTimeString()]);

            $now = now()->toDateTimeString();
            $subscription = OrgSubscription::query()->create([
                'org_id' => $org->org_id,
                'package_id' => $package->id,
                'token' => $data['token'] ?? $this->generateToken($package),
                'status' => $data['status'] ?? 'active',
                'dt_start' => $data['dt_start'] ?? now()->toDateString(),
                'dt_expire' => $data['dt_expire'],
                'meta' => $data['meta'] ?? null,
                'created_by' => $actor,
                'updated_by' => $actor,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->syncServices($subscription, $package, $actor);

            return $subscription->refresh()->load(['package', 'services']);
        });
    }

    public function update(OrgSubscription $subscription, array $data, string $actor): OrgSubscription
    {
        if (isset($data['package_id']) && (int) $data['package_id'] !== (int) $subscription->package_id) {
            $package = Package::query()->findOrFail($data['package_id']);
            $subscription->package_id = $package->id;
        }

        foreach (['status', 'dt_start', 'dt_expire'] as $field) {
            if (array_key_exists($field, $data)) {
                $subscription->{$field} = $data[$field];
            }
        }

        if (isset($data['token']) && $data['token'] !== '') {
            $subscription->token = (string) $data['token'];
        }

        $subscription->updated_by = $actor;
        $subscription->updated_at = now()->toDateTimeString();
        $subscription->save();

        // Refresh the quota snapshot when moving to another package.
        if (isset($package) && $package) {
            $this->syncServices($subscription, $package, $actor);
        }

        return $subscription->refresh()->load(['package', 'services']);
    }

    public function renew(OrgSubscription $current, array $data, string $actor): OrgSubscription
    {
        $package = Package::query()->findOrFail($data['package_id'] ?? $current->package_id);

        $data['package_id'] = $package->id;
        $data['dt_start'] = $data['dt_start'] ?? now()->toDateString();
        $data['dt_expire'] = $data['dt_expire'] ?? now()->addYear()->toDateString();
        $data['status'] = 'active';
        $data['token'] = $this->generateToken($package);

        $created = $this->create($current->org, $data, $actor);

        $current->refresh();

        return $created;
    }

    public function rotateToken(OrgSubscription $subscription, string $actor): OrgSubscription
    {
        $package = $subscription->package;
        $subscription->token = $this->generateToken($package);
        $subscription->updated_by = $actor;
        $subscription->updated_at = now()->toDateTimeString();
        $subscription->save();

        return $subscription->refresh();
    }

    public function revoke(OrgSubscription $subscription, string $actor): OrgSubscription
    {
        $subscription->status = 'revoked';
        $subscription->updated_by = $actor;
        $subscription->updated_at = now()->toDateTimeString();
        $subscription->save();

        return $subscription->refresh();
    }

    public function generateToken(?Package $package = null): string
    {
        $one = strtoupper(str_replace('-', '', (string) Str::uuid()));
        $two = strtoupper(str_replace('-', '', (string) Str::uuid()));
        $token = $one.'WP'.now()->format('YmdHis').$two;

        if ($package) {
            $token .= 'PKG'.$package->id;
        }

        return $token;
    }

    /**
     * Copy package service quotas into the subscription snapshot. Packages
     * without configured services get unlimited access to every active service.
     */
    public function syncServices(OrgSubscription $subscription, ?Package $package = null, ?string $actor = null): void
    {
        $package ??= $subscription->package;

        $rows = $package
            ? $package->services()->where('is_active', 1)->get()->keyBy('service_key')
            : collect();

        if ($rows->isEmpty()) {
            $keys = ApiService::query()->where('is_active', 1)->pluck('service_key');
        } else {
            $keys = $rows->keys();
        }

        $now = now()->toDateTimeString();

        foreach ($keys as $serviceKey) {
            $source = $rows->get($serviceKey);

            OrgSubscriptionServiceRow::query()->updateOrCreate(
                [
                    'org_subscription_id' => $subscription->id,
                    'service_key' => $serviceKey,
                ],
                [
                    'quota_total' => $source?->quota_total,
                    'counts_against_quota' => $source ? (bool) $source->counts_against_quota : true,
                    'status' => 'active',
                    'dt_start' => $subscription->dt_start,
                    'dt_expire' => $subscription->dt_expire,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    /**
     * Create or update the per-service quota row for a subscription. An empty
     * quota_total means unlimited; passing reset_used starts the counter at 0.
     */
    public function setServiceQuota(
        OrgSubscription $subscription,
        string $serviceKey,
        array $data,
        string $actor,
    ): OrgSubscriptionServiceRow {
        $now = now()->toDateTimeString();

        $row = OrgSubscriptionServiceRow::query()->firstOrNew([
            'org_subscription_id' => $subscription->id,
            'service_key' => $serviceKey,
        ]);

        if (array_key_exists('quota_total', $data)) {
            $quota = $data['quota_total'];
            $row->quota_total = ($quota === null || $quota === '') ? null : max(0, (int) $quota);
        }

        if (array_key_exists('counts_against_quota', $data)) {
            $row->counts_against_quota = (bool) $data['counts_against_quota'];
        }

        if (array_key_exists('status', $data)) {
            $row->status = (string) $data['status'];
        }

        if (array_key_exists('dt_start', $data)) {
            $row->dt_start = $data['dt_start'];
        }

        if (array_key_exists('dt_expire', $data)) {
            $row->dt_expire = $data['dt_expire'];
        }

        if (! empty($data['reset_used'])) {
            $row->quota_used = 0;
        }

        if (! $row->exists) {
            $row->quota_used = 0;
            $row->status ??= 'active';
            $row->counts_against_quota ??= true;
            $row->dt_start ??= $subscription->dt_start;
            $row->dt_expire ??= $subscription->dt_expire;
            $row->created_at = $now;
        }

        $row->updated_at = $now;
        $row->save();

        return $row->refresh();
    }

    public function resetAllUsage(OrgSubscription $subscription, string $actor): int
    {
        $now = now()->toDateTimeString();

        return OrgSubscriptionServiceRow::query()
            ->where('org_subscription_id', $subscription->id)
            ->update(['quota_used' => 0, 'updated_at' => $now]);
    }

    /** @return array<string, array<string, mixed>> */
    public function summary(OrgSubscription $subscription): array
    {
        return app(OrgQuotaService::class)->summary($subscription->id);
    }

    /** @return array<string, mixed> */
    public function payload(OrgSubscription $subscription): array
    {
        $subscription->loadMissing(['package', 'org']);

        return [
            'id' => $subscription->id,
            'org_id' => $subscription->org_id,
            'status' => $subscription->status,
            'token' => $subscription->token,
            'package' => $subscription->package ? [
                'id' => $subscription->package->id,
                'name' => $subscription->package->name,
            ] : null,
            'dt_start' => optional($subscription->dt_start)->toDateString(),
            'dt_expire' => optional($subscription->dt_expire)->toDateString(),
            'is_usable' => $subscription->isUsable(),
            'services' => $this->summary($subscription),
        ];
    }
}
