<?php

namespace App\Services\Admin;

use App\Models\Subscription;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class SubscriptionService
{
    public function paginate(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage ?? (int) config('panel.pagination', 25), 100));
        $account = trim((string) ($filters['account'] ?? ''));
        $serviceKey = (string) ($filters['service_key'] ?? '');
        $active = $filters['is_active'] ?? null;
        $expired = (string) ($filters['expired'] ?? '');
        $today = now()->toDateString();

        return Subscription::query()
            ->when($account !== '', fn ($query) => $query->where('account', 'like', "%{$account}%"))
            ->when($serviceKey !== '', fn ($query) => $query->where('service_key', $serviceKey))
            ->when($active !== null && $active !== '', fn ($query) => $query->where('is_active', (bool) $active))
            ->when($expired === '1', fn ($query) => $query->where('dt_expire', '<', $today))
            ->when($expired === '0', fn ($query) => $query->where('dt_expire', '>=', $today))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $id): Subscription
    {
        return Subscription::query()->findOrFail($id);
    }

    public function save(array $data, string $actor, ?Subscription $row = null): Subscription
    {
        $data['account'] = strtolower(trim($data['account']));

        if ($row === null) {
            $row = Subscription::query()->updateOrCreate(
                ['account' => $data['account'], 'service_key' => $data['service_key']],
                [
                    'dt_start' => $data['dt_start'] ?? null,
                    'dt_expire' => $data['dt_expire'],
                    'is_active' => (bool) ($data['is_active'] ?? true),
                    'note' => $data['note'] ?? null,
                    'created_by' => $actor,
                    'updated_by' => $actor,
                    'created_at' => now()->toDateTimeString(),
                    'updated_at' => now()->toDateTimeString(),
                ]
            );
        } else {
            $row->account = $data['account'];
            $row->service_key = $data['service_key'];
            $row->dt_start = $data['dt_start'] ?? null;
            $row->dt_expire = $data['dt_expire'];
            $row->is_active = (bool) ($data['is_active'] ?? $row->is_active);
            $row->note = $data['note'] ?? null;
            $row->updated_by = $actor;
            $row->updated_at = now()->toDateTimeString();
            $row->save();
        }

        $this->forgetCache($row->account);

        return $row;
    }

    public function delete(Subscription $row): void
    {
        $this->forgetCache($row->account);
        $row->delete();
    }

    public function forgetCache(string $account): void
    {
        Cache::forget('access:subs:'.sha1(strtolower($account)));
    }
}
