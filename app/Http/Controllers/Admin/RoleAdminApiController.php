<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ResponseController;
use App\Models\AccountRole;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class RoleAdminApiController extends ResponseController
{
    public function index(): JsonResponse
    {
        return $this->success(Role::query()->orderByDesc('priority')->orderBy('name')->get());
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $row = Role::query()->findOrFail($id);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'priority' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        foreach (['name', 'description', 'priority'] as $field) {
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

        return $this->success($row, 'Role updated');
    }

    public function accountRoles(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 50), 100));
        $email = trim((string) $request->query('email', ''));
        $active = $request->query('is_active');

        $rows = AccountRole::query()
            ->with('role:id,code,name,priority,is_active')
            ->when($email !== '', fn ($q) => $q->where('email', 'like', "%{$email}%"))
            ->when($active !== null && $active !== '', fn ($q) => $q->where('is_active', (bool) $active))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated($rows);
    }

    public function storeAccountRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'role_code' => ['required', 'string', 'exists:roles,code'],
            'is_active' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $email = strtolower(trim($data['email']));
        $role = Role::query()->where('code', $data['role_code'])->firstOrFail();

        $row = AccountRole::query()->updateOrCreate(
            ['email' => $email, 'role_id' => $role->id],
            [
                'is_active' => (bool) ($data['is_active'] ?? true),
                'assigned_by' => (string) $request->attributes->get('admin_user', 'admin'),
                'reason' => $data['reason'] ?? null,
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ]
        );

        Cache::forget('access:roles:'.sha1($email));

        return $this->created($row->load('role:id,code,name,priority,is_active'), 'Role assigned');
    }

    public function updateAccountRole(Request $request, int $id): JsonResponse
    {
        $row = AccountRole::query()->findOrFail($id);

        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if (array_key_exists('is_active', $data)) {
            $row->is_active = (bool) $data['is_active'];
        }
        if (array_key_exists('reason', $data)) {
            $row->reason = $data['reason'];
        }
        $row->updated_at = now()->toDateTimeString();
        $row->save();

        Cache::forget('access:roles:'.sha1(strtolower($row->email)));

        return $this->success($row->load('role:id,code,name,priority,is_active'), 'Account role updated');
    }

    public function destroyAccountRole(int $id): JsonResponse
    {
        $row = AccountRole::query()->findOrFail($id);
        Cache::forget('access:roles:'.sha1(strtolower($row->email)));
        $row->delete();

        return $this->success(null, 'Account role removed');
    }
}
