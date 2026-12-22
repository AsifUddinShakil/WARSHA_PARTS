<?php

namespace App\Services\Org;

use App\Models\Org;
use App\Models\OrgAccount;
use App\Models\OrgSubscription;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class OrgService
{
    public function paginate(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return Org::query()
            ->search($filters['search'] ?? null)
            ->when(($filters['state'] ?? '') !== '', fn ($q) => $q->where('state', $filters['state']))
            ->withCount('accounts')
            ->orderBy('name')
            ->paginate(max(1, min($perPage, 100)))
            ->withQueryString();
    }

    public function find(string $orgId): Org
    {
        return Org::query()->findOrFail($orgId);
    }

    public function create(array $data, string $actor): Org
    {
        $now = now()->toDateTimeString();

        return Org::query()->create([
            'org_id' => (string) Str::uuid(),
            'name' => $data['name'],
            'name_ar' => $data['name_ar'] ?? null,
            'state' => $data['state'] ?? 'active',
            'created_by' => $actor,
            'updated_by' => $actor,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function update(Org $org, array $data, string $actor): Org
    {
        foreach (['name', 'name_ar', 'state'] as $field) {
            if (array_key_exists($field, $data)) {
                $org->{$field} = $data[$field];
            }
        }

        $org->updated_by = $actor;
        $org->updated_at = now()->toDateTimeString();
        $org->save();

        return $org->refresh();
    }

    public function archive(Org $org, string $actor): Org
    {
        $org->accounts()->update(['enable' => false, 'updated_at' => now()->toDateTimeString()]);

        return $this->update($org, ['state' => 'archive'], $actor);
    }

    public function accounts(Org $org, array $filters = [], int $perPage = 50): LengthAwarePaginator
    {
        return $org->accounts()
            ->when(($filters['search'] ?? '') !== '', function ($q) use ($filters) {
                $term = $filters['search'];
                $q->where(function ($w) use ($term) {
                    $w->where('email', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%")
                        ->orWhere('name_ar', 'like', "%{$term}%");
                });
            })
            ->when(isset($filters['enable']) && $filters['enable'] !== '', fn ($q) => $q->where('enable', filter_var($filters['enable'], FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('email')
            ->paginate(max(1, min($perPage, 100)))
            ->withQueryString();
    }

    public function createAccount(Org $org, array $data, string $actor): OrgAccount
    {
        $now = now()->toDateTimeString();

        return OrgAccount::query()->create([
            'email' => strtolower(trim($data['email'])),
            'org_id' => $org->org_id,
            'name' => $data['name'] ?? null,
            'name_ar' => $data['name_ar'] ?? null,
            'mobile' => $data['mobile'] ?? null,
            'enable' => (bool) ($data['enable'] ?? true),
            'created_by' => $actor,
            'updated_by' => $actor,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function updateAccount(OrgAccount $account, array $data, string $actor): OrgAccount
    {
        foreach (['name', 'name_ar', 'mobile'] as $field) {
            if (array_key_exists($field, $data)) {
                $account->{$field} = $data[$field];
            }
        }

        if (array_key_exists('enable', $data)) {
            $account->enable = (bool) $data['enable'];
        }

        $account->updated_by = $actor;
        $account->updated_at = now()->toDateTimeString();
        $account->save();

        return $account->refresh();
    }

    public function disableAccount(OrgAccount $account, string $actor): OrgAccount
    {
        return $this->updateAccount($account, ['enable' => false], $actor);
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        return [
            'total' => Org::query()->count(),
            'active' => Org::query()->where('state', 'active')->count(),
            'archived' => Org::query()->where('state', 'archive')->count(),
            'expiring' => OrgSubscription::query()
                ->where('status', 'active')
                ->whereBetween('dt_expire', [now()->toDateString(), now()->addDays(30)->toDateString()])
                ->count(),
        ];
    }
}
