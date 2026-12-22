<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\AccessOverride;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AccessOverrideAdminApiController extends ResponseController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));
        $search = trim((string) $request->query('search', $request->query('q', '')));
        $active = $request->query('is_active');

        $rows = AccessOverride::query()
            ->when($search !== '', fn ($q) => $q->where('email', 'like', "%{$search}%"))
            ->when($active !== null && $active !== '', fn ($q) => $q->where('is_active', (bool) $active))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($rows);
    }

    public function show(int $id): JsonResponse
    {
        return $this->success(AccessOverride::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $email = strtolower(trim($data['email']));

        if (AccessOverride::query()->where('email', $email)->exists()) {
            return $this->error('An override already exists for this email', 422, [
                'email' => ['An override already exists for this email.'],
            ]);
        }

        $row = AccessOverride::query()->create([
            'email' => $email,
            'rules' => $this->normalizeRules($data['rules'] ?? []),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'reason' => $data['reason'] ?? null,
            'created_by' => (string) $request->attributes->get('admin_user', 'admin'),
            'updated_by' => (string) $request->attributes->get('admin_user', 'admin'),
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        Cache::forget('access:override:'.sha1($email));

        return $this->created($row, 'Access override created');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $row = AccessOverride::query()->findOrFail($id);
        $data = $this->validated($request, true);

        if (isset($data['email'])) {
            $email = strtolower(trim($data['email']));
            $exists = AccessOverride::query()
                ->where('email', $email)
                ->where('id', '!=', $row->id)
                ->exists();
            if ($exists) {
                return $this->error('An override already exists for this email', 422, [
                    'email' => ['An override already exists for this email.'],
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

        $row->updated_by = (string) $request->attributes->get('admin_user', 'admin');
        $row->updated_at = now()->toDateTimeString();
        $row->save();

        Cache::forget('access:override:'.sha1(strtolower($row->email)));

        return $this->success($row, 'Access override updated');
    }

    public function destroy(int $id): JsonResponse
    {
        $row = AccessOverride::query()->findOrFail($id);
        Cache::forget('access:override:'.sha1(strtolower($row->email)));
        $row->delete();

        return $this->success(null, 'Access override deleted');
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'email' => [$required, 'email', 'max:150'],
            'rules' => ['sometimes', 'array'],
            'rules.subscription' => ['sometimes', 'boolean'],
            'rules.country' => ['sometimes', 'boolean'],
            'rules.account_active' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
    }

    private function normalizeRules(array $rules, array|string|null $existing = []): array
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
}
