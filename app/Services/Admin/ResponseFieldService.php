<?php

namespace App\Services\Admin;

use App\Models\ApiResponseField;
use App\Models\ApiResponseRoleField;
use App\Models\ApiService;
use App\Models\Role;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ResponseFieldService
{
    public function services(): Collection
    {
        return ApiService::query()->orderBy('service_name')->get();
    }

    public function fields(string $serviceKey): Collection
    {
        return ApiResponseField::query()->where('service_key', $serviceKey)->orderBy('sort_order')->orderBy('field_key')->get();
    }

    public function roles(): Collection
    {
        return Role::query()->orderByDesc('rank')->orderBy('name')->get();
    }

    /** @return array<string, array<string, bool>> */
    public function matrix(string $serviceKey): array
    {
        $rows = ApiResponseRoleField::query()
            ->where('service_key', $serviceKey)
            ->get(['field_key', 'role_code', 'is_visible']);

        $matrix = [];
        foreach ($rows as $row) {
            $matrix[$row->field_key][$row->role_code] = (bool) $row->is_visible;
        }

        return $matrix;
    }

    /** @param array<string, mixed> $data */
    public function saveField(string $serviceKey, array $data, ?ApiResponseField $field = null): ApiResponseField
    {
        $payload = [
            'service_key' => $serviceKey,
            'field_key' => $data['field_key'] ?? $field?->field_key,
            'label' => $data['label'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'updated_at' => now()->toDateTimeString(),
        ];

        if ($field) {
            $field->fill($payload)->save();

            return $field->refresh();
        }

        $payload['created_at'] = now()->toDateTimeString();

        return ApiResponseField::query()->create($payload);
    }

    public function deleteField(ApiResponseField $field): void
    {
        DB::transaction(function () use ($field): void {
            ApiResponseRoleField::query()
                ->where('service_key', $field->service_key)
                ->where('field_key', $field->field_key)
                ->delete();
            DB::table('api_response_package_fields')
                ->where('service_key', $field->service_key)
                ->where('field_key', $field->field_key)
                ->delete();
            $field->delete();
        });
    }

    /** @param array<string, array<string, mixed>> $visible */
    public function saveMatrix(string $serviceKey, array $visible, string $actor): void
    {
        $now = now()->toDateTimeString();
        DB::transaction(function () use ($serviceKey, $visible, $actor, $now): void {
            foreach ($visible as $fieldKey => $roles) {
                foreach ((array) $roles as $roleCode => $isVisible) {
                    ApiResponseRoleField::query()->updateOrCreate(
                        ['service_key' => $serviceKey, 'role_code' => $roleCode, 'field_key' => $fieldKey],
                        ['is_visible' => (bool) $isVisible ? 1 : 0, 'updated_by' => $actor, 'updated_at' => $now]
                    );
                }
            }
        });
    }
}
