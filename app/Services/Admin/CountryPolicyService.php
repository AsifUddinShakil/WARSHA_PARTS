<?php

namespace App\Services\Admin;

use App\Models\CountryPolicy;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class CountryPolicyService
{
    public function paginate(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage ?? (int) config('panel.pagination', 25), 100));
        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        $status = (string) ($filters['status'] ?? '');

        return CountryPolicy::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhere('name_en', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', 1))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', 0))
            ->orderBy('name_en')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(string $code): CountryPolicy
    {
        return CountryPolicy::query()->findOrFail(strtoupper($code));
    }

    public function update(CountryPolicy $country, array $data, string $actor): CountryPolicy
    {
        if (array_key_exists('is_active', $data)) {
            $country->is_active = (bool) $data['is_active'];
        }
        if (array_key_exists('name_en', $data)) {
            $country->name_en = $data['name_en'];
        }
        if (array_key_exists('name_ar', $data)) {
            $country->name_ar = $data['name_ar'];
        }

        $country->updated_by = $actor;
        $country->updated_at = now()->toDateTimeString();
        $country->save();

        $this->forgetCache();

        return $country;
    }

    public function toggle(CountryPolicy $country, string $actor): CountryPolicy
    {
        $country->is_active = ! $country->is_active;
        $country->updated_by = $actor;
        $country->updated_at = now()->toDateTimeString();
        $country->save();

        $this->forgetCache();

        return $country;
    }

    public function counts(): array
    {
        return [
            'total' => CountryPolicy::query()->count(),
            'active' => CountryPolicy::query()->where('is_active', 1)->count(),
            'inactive' => CountryPolicy::query()->where('is_active', 0)->count(),
        ];
    }

    public function forgetCache(): void
    {
        Cache::forget('access:countries:active');
    }
}
