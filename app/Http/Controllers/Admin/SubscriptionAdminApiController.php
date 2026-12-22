<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SubscriptionAdminApiController extends ResponseController
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));
        $account = trim((string) $request->query('account', ''));
        $serviceKey = (string) $request->query('service_key', '');
        $active = $request->query('is_active');
        $expired = $request->query('expired');
        $today = now()->toDateString();

        $rows = Subscription::query()
            ->when($account !== '', fn ($q) => $q->where('account', 'like', "%{$account}%"))
            ->when($serviceKey !== '', fn ($q) => $q->where('service_key', $serviceKey))
            ->when($active !== null && $active !== '', fn ($q) => $q->where('is_active', (bool) $active))
            ->when($expired === '1' || $expired === 'true', fn ($q) => $q->where('dt_expire', '<', $today))
            ->when($expired === '0' || $expired === 'false', fn ($q) => $q->where('dt_expire', '>=', $today))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($rows);
    }

    public function show(int $id): JsonResponse
    {
        return $this->success(Subscription::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'account' => ['required', 'email', 'max:150'],
            'service_key' => ['required', 'string', 'max:100', 'exists:api_services,service_key'],
            'dt_start' => ['nullable', 'date'],
            'dt_expire' => ['required', 'date', 'after_or_equal:dt_start'],
            'is_active' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $account = strtolower(trim($data['account']));
        $row = Subscription::query()->updateOrCreate(
            ['account' => $account, 'service_key' => $data['service_key']],
            [
                'dt_start' => $data['dt_start'] ?? null,
                'dt_expire' => $data['dt_expire'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'note' => $data['note'] ?? null,
                'created_by' => (string) $request->attributes->get('admin_user', 'admin'),
                'updated_by' => (string) $request->attributes->get('admin_user', 'admin'),
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ]
        );

        Cache::forget('access:subs:'.sha1($account));

        return $this->created($row, 'Subscription saved');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $row = Subscription::query()->findOrFail($id);

        $data = $request->validate([
            'account' => ['sometimes', 'required', 'email', 'max:150'],
            'service_key' => ['sometimes', 'required', 'string', 'max:100', 'exists:api_services,service_key'],
            'dt_start' => ['sometimes', 'nullable', 'date'],
            'dt_expire' => ['sometimes', 'required', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if (isset($data['account'])) {
            $row->account = strtolower(trim($data['account']));
        }
        foreach (['service_key', 'dt_start', 'dt_expire', 'note'] as $field) {
            if (array_key_exists($field, $data)) {
                $row->{$field} = $data[$field];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $row->is_active = (bool) $data['is_active'];
        }

        $row->updated_by = (string) $request->attributes->get('admin_user', 'admin');
        $row->updated_at = now()->toDateTimeString();
        $row->save();

        Cache::forget('access:subs:'.sha1(strtolower($row->account)));

        return $this->success($row, 'Subscription updated');
    }

    public function destroy(int $id): JsonResponse
    {
        $row = Subscription::query()->findOrFail($id);
        Cache::forget('access:subs:'.sha1(strtolower($row->account)));
        $row->delete();

        return $this->success(null, 'Subscription deleted');
    }
}
