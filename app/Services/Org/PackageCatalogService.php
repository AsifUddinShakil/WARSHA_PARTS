<?php

namespace App\Services\Org;

use App\Models\ApiService;
use App\Models\Package;
use App\Models\PackageService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PackageCatalogService
{
    /** @param array<string, mixed> $filters */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Package::query()->withCount(['subscriptions']);

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $query->where('name', 'like', "%{$search}%");
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', (int) $filters['is_active']);
        }

        return $query->orderBy('name')->paginate($perPage)->withQueryString();
    }

    public function allActive(): Collection
    {
        return Package::query()->where('is_active', 1)->orderBy('name')->get();
    }

    /** @param array<string, mixed> $data */
    public function save(array $data, string $actor, ?Package $package = null): Package
    {
        $payload = [
            'name' => $data['name'] ?? $package?->name,
            'description' => $data['description'] ?? $package?->description,
            'is_active' => (bool) ($data['is_active'] ?? $package?->is_active ?? true),
            'updated_by' => $actor,
        ];

        if ($package) {
            $package->fill($payload)->save();

            return $package->refresh();
        }

        $payload['created_by'] = $actor;
        $payload['created_at'] = now()->toDateTimeString();
        $payload['updated_at'] = now()->toDateTimeString();

        return Package::query()->create($payload);
    }

    public function delete(Package $package): void
    {
        $package->delete();
    }

    public function serviceRows(Package $package): Collection
    {
        $assigned = PackageService::query()->where('package_id', $package->id)->get()->keyBy('service_key');

        return ApiService::query()->orderBy('service_key')->get()->map(function (ApiService $service) use ($assigned) {
            $row = $assigned->get($service->service_key);

            return [
                'service_key' => $service->service_key,
                'service_name' => $service->service_name,
                'assigned' => $row !== null,
                'quota_total' => $row?->quota_total,
                'counts_against_quota' => (bool) ($row?->counts_against_quota ?? true),
                'is_active' => (bool) ($row?->is_active ?? true),
            ];
        });
    }

    /** @param array<int, array<string, mixed>> $services */
    public function syncServices(Package $package, array $services, string $actor): void
    {
        DB::transaction(function () use ($package, $services): void {
            PackageService::query()->where('package_id', $package->id)->delete();
            $now = now()->toDateTimeString();
            foreach ($services as $service) {
                PackageService::query()->create([
                    'package_id' => $package->id,
                    'service_key' => $service['service_key'],
                    'quota_total' => $service['quota_total'] ?? null,
                    'counts_against_quota' => (bool) ($service['counts_against_quota'] ?? true),
                    'is_active' => (bool) ($service['is_active'] ?? true),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    /** @return array<string, mixed> */
    public function fieldMatrix(Package $package, string $serviceKey): array
    {
        $fields = DB::table('api_response_fields')
            ->where('service_key', $serviceKey)
            ->where('is_active', 1)
            ->orderBy('sort_order')
            ->get();

        $visible = DB::table('api_response_package_fields')
            ->where('package_id', $package->id)
            ->where('service_key', $serviceKey)
            ->pluck('is_visible', 'field_key');

        return [
            'fields' => $fields->map(fn ($field) => ['field_key' => $field->field_key, 'label' => $field->label])->values()->all(),
            'rows' => $fields->mapWithKeys(fn ($field) => [$field->field_key => (bool) ($visible[$field->field_key] ?? false)])->all(),
        ];
    }

    /** @param array<string, mixed> $visible */
    public function saveFieldMatrix(Package $package, string $serviceKey, array $visible, string $actor): void
    {
        $now = now()->toDateTimeString();
        foreach ($visible as $fieldKey => $isVisible) {
            DB::table('api_response_package_fields')->updateOrInsert(
                ['package_id' => $package->id, 'service_key' => $serviceKey, 'field_key' => $fieldKey],
                ['is_visible' => (bool) $isVisible ? 1 : 0, 'updated_by' => $actor, 'updated_at' => $now]
            );
        }
    }
}
