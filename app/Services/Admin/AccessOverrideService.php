<?php

namespace App\Services\Admin;

use App\Models\AccessOverride;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class AccessOverrideService
{
    public function paginate(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage ?? (int) config('panel.pagination', 25), 100));
        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));
        $active = $filters['is_active'] ?? null;

        return AccessOverride::query()
            ->when($search !== '', fn ($query) => $query->where('email', 'like', "%{$search}%"))
            ->when($active !== null && $active !== '', fn ($query) => $query->where('is_active', (bool) $active))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $id): AccessOverride
    {
        return AccessOverride::query()->findOrFail($id);
    }

    public function create(array $data, string $actor): AccessOverride
    {
        $email = $this->normalizeEmail($data['email']);

        if (AccessOverride::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An override already exists for this email.',
            ]);
        }

        $row = AccessOverride::query()->create([
            'email' => $email,
            'rules' => $this->normalizeRules($data['rules'] ?? []),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'reason' => $data['reason'] ?? null,
            'created_by' => $actor,
            'updated_by' => $actor,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        $this->forgetCache($email);

        return $row;
    }

    public function update(AccessOverride $row, array $data, string $actor): AccessOverride
    {
        $oldEmail = $row->email;

        if (array_key_exists('email', $data)) {
            $email = $this->normalizeEmail($data['email']);

            $exists = AccessOverride::query()
                ->where('email', $email)
                ->where('id', '!=', $row->id)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'email' => 'An override already exists for this email.',
                ]);
            }

            $row->email = $email;
        }

        if (array_key_exists('rules', $data)) {
            $row->rules = $this->normalizeRules($data['rules'] ?? [], $row->rules);
        }
        if (array_key_exists('is_active', $data)) {
            $row->is_active = (bool) $data['is_active'];
        }
        if (array_key_exists('reason', $data)) {
            $row->reason = $data['reason'];
        }

        $row->updated_by = $actor;
        $row->updated_at = now()->toDateTimeString();
        $row->save();

        $this->forgetCache($oldEmail);
        $this->forgetCache($row->email);

        return $row;
    }

    public function delete(AccessOverride $row): void
    {
        $email = $row->email;
        $row->delete();
        $this->forgetCache($email);
    }

    public function normalizeRules(array $rules, array|string|null $existing = []): array
    {
        if (is_string($existing)) {
            $existing = json_decode($existing, true) ?: [];
        }

        return [
            'subscription' => (bool) ($rules['subscription'] ?? $existing['subscription'] ?? false),
            'country' => (bool) ($rules['country'] ?? $existing['country'] ?? false),
            'account_active' => (bool) ($rules['account_active'] ?? $existing['account_active'] ?? false),
        ];
    }

    public function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public function forgetCache(string $email): void
    {
        Cache::forget('access:override:'.sha1(strtolower($email)));
    }
}
