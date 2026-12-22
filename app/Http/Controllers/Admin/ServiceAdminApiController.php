<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\ApiService;
use App\Models\ApiServiceDependency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceAdminApiController extends ResponseController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));
        $search = trim((string) $request->query('search', ''));
        $active = $request->query('is_active');

        $rows = ApiService::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('service_key', 'like', "%{$search}%")
                        ->orWhere('service_name', 'like', "%{$search}%")
                        ->orWhere('route_name', 'like', "%{$search}%");
                });
            })
            ->when($active !== null && $active !== '', fn ($q) => $q->where('is_active', (bool) $active))
            ->orderBy('service_name')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($rows);
    }

    public function show(string $serviceKey): JsonResponse
    {
        return $this->success(ApiService::query()->findOrFail($serviceKey));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'service_key' => ['required', 'string', 'max:100', 'unique:api_services,service_key'],
            'service_name' => ['required', 'string', 'max:150'],
            'route_name' => ['nullable', 'string', 'max:150', 'unique:api_services,route_name'],
            'method' => ['nullable', 'string', 'max:10'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $row = ApiService::query()->create([
            'service_key' => $data['service_key'],
            'service_name' => $data['service_name'],
            'route_name' => $data['route_name'] ?? null,
            'method' => $data['method'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        return $this->created($row, 'Service created');
    }

    public function update(Request $request, string $serviceKey): JsonResponse
    {
        $row = ApiService::query()->findOrFail($serviceKey);

        $data = $request->validate([
            'service_name' => ['sometimes', 'required', 'string', 'max:150'],
            'route_name' => ['sometimes', 'nullable', 'string', 'max:150', 'unique:api_services,route_name,'.$row->service_key.',service_key'],
            'method' => ['sometimes', 'nullable', 'string', 'max:10'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        foreach (['service_name', 'route_name', 'method'] as $field) {
            if (array_key_exists($field, $data)) {
                $row->{$field} = $data[$field];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $row->is_active = (bool) $data['is_active'];
        }
        $row->updated_at = now()->toDateTimeString();
        $row->save();

        return $this->success($row, 'Service updated');
    }

    public function destroy(string $serviceKey): JsonResponse
    {
        $row = ApiService::query()->findOrFail($serviceKey);
        $row->delete();

        return $this->success(null, 'Service deleted');
    }

    public function dependencies(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));
        $parent = $request->query('parent');
        $child = $request->query('child');
        $active = $request->query('is_active');

        $rows = ApiServiceDependency::query()
            ->when($parent, fn ($q) => $q->where('parent_service_key', $parent))
            ->when($child, fn ($q) => $q->where('child_service_key', $child))
            ->when($active !== null && $active !== '', fn ($q) => $q->where('is_active', (bool) $active))
            ->orderBy('parent_service_key')
            ->orderBy('child_service_key')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($rows);
    }

    public function storeDependency(Request $request): JsonResponse
    {
        $data = $request->validate([
            'parent_service_key' => ['required', 'string', 'max:100', 'different:child_service_key', 'exists:api_services,service_key'],
            'child_service_key' => ['required', 'string', 'max:100', 'exists:api_services,service_key'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $row = ApiServiceDependency::query()->updateOrCreate(
            [
                'parent_service_key' => $data['parent_service_key'],
                'child_service_key' => $data['child_service_key'],
            ],
            [
                'is_active' => (bool) ($data['is_active'] ?? true),
                'created_at' => now()->toDateTimeString(),
            ]
        );

        return $this->created($row, 'Service dependency saved');
    }

    public function updateDependency(Request $request, int $id): JsonResponse
    {
        $row = ApiServiceDependency::query()->findOrFail($id);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $row->is_active = (bool) $data['is_active'];
        $row->save();

        return $this->success($row, 'Service dependency updated');
    }

    public function destroyDependency(int $id): JsonResponse
    {
        ApiServiceDependency::query()->findOrFail($id)->delete();

        return $this->success(null, 'Service dependency deleted');
    }
}
