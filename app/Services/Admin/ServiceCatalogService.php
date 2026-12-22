<?php

namespace App\Services\Admin;

use App\Models\ApiService;
use App\Models\ApiServiceDependency;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ServiceCatalogService
{
    public function paginate(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage ?? (int) config('panel.pagination', 25), 100));
        $search = trim((string) ($filters['search'] ?? ''));
        $active = $filters['is_active'] ?? null;

        return ApiService::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('service_key', 'like', "%{$search}%")
                        ->orWhere('service_name', 'like', "%{$search}%")
                        ->orWhere('route_name', 'like', "%{$search}%");
                });
            })
            ->when($active !== null && $active !== '', fn ($query) => $query->where('is_active', (bool) $active))
            ->orderBy('service_name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function all()
    {
        return ApiService::query()->orderBy('service_name')->get();
    }

    public function find(string $serviceKey): ApiService
    {
        return ApiService::query()->findOrFail($serviceKey);
    }

    public function create(array $data, string $actor): ApiService
    {
        return ApiService::query()->create([
            'service_key' => $data['service_key'],
            'service_name' => $data['service_name'],
            'route_name' => $data['route_name'] ?? null,
            'method' => $data['method'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    public function update(ApiService $service, array $data, string $actor): ApiService
    {
        foreach (['service_name', 'route_name', 'method'] as $field) {
            if (array_key_exists($field, $data)) {
                $service->{$field} = $data[$field];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $service->is_active = (bool) $data['is_active'];
        }
        $service->updated_at = now()->toDateTimeString();
        $service->save();

        return $service;
    }

    public function delete(ApiService $service): void
    {
        $service->delete();
    }

    public function dependencies(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage ?? (int) config('panel.pagination', 25), 100));
        $parent = $filters['parent'] ?? null;
        $child = $filters['child'] ?? null;
        $active = $filters['is_active'] ?? null;

        return ApiServiceDependency::query()
            ->when($parent, fn ($query) => $query->where('parent_service_key', $parent))
            ->when($child, fn ($query) => $query->where('child_service_key', $child))
            ->when($active !== null && $active !== '', fn ($query) => $query->where('is_active', (bool) $active))
            ->orderBy('parent_service_key')
            ->orderBy('child_service_key')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findDependency(int $id): ApiServiceDependency
    {
        return ApiServiceDependency::query()->findOrFail($id);
    }

    public function createDependency(array $data): ApiServiceDependency
    {
        if ($data['parent_service_key'] === $data['child_service_key']) {
            throw ValidationException::withMessages([
                'child_service_key' => 'A service cannot depend on itself.',
            ]);
        }

        if ($this->wouldCreateCycle($data['parent_service_key'], $data['child_service_key'])) {
            throw ValidationException::withMessages([
                'child_service_key' => 'This dependency would create a cycle.',
            ]);
        }

        return ApiServiceDependency::query()->updateOrCreate(
            [
                'parent_service_key' => $data['parent_service_key'],
                'child_service_key' => $data['child_service_key'],
            ],
            [
                'is_active' => (bool) ($data['is_active'] ?? true),
                'created_at' => now()->toDateTimeString(),
            ]
        );
    }

    /**
     * A cycle exists if the child already (transitively) depends on the parent.
     */
    public function wouldCreateCycle(string $parent, string $child): bool
    {
        $seen = [];
        $stack = [$child];

        while ($stack !== []) {
            $current = array_pop($stack);

            if ($current === $parent) {
                return true;
            }
            if (isset($seen[$current])) {
                continue;
            }

            $seen[$current] = true;

            $children = ApiServiceDependency::query()
                ->where('parent_service_key', $current)
                ->where('is_active', 1)
                ->pluck('child_service_key')
                ->all();

            foreach ($children as $next) {
                $stack[] = $next;
            }
        }

        return false;
    }

    public function updateDependency(ApiServiceDependency $dependency, array $data): ApiServiceDependency
    {
        $dependency->is_active = (bool) ($data['is_active'] ?? $dependency->is_active);
        $dependency->save();

        return $dependency;
    }

    public function deleteDependency(ApiServiceDependency $dependency): void
    {
        $dependency->delete();
    }
}
