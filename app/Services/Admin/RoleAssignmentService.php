<?php

namespace App\Services\Admin;

use App\Models\AccountRole;
use App\Models\Role;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class RoleAssignmentService
{
    public function roles()
    {
        return Role::query()->orderByDesc('priority')->orderBy('name')->get();
    }

    public function findRole(int $id): Role
    {
        return Role::query()->findOrFail($id);
    }

    public function updateRole(Role $role, array $data, string $actor): Role
    {
        foreach (['name', 'description', 'priority'] as $field) {
            if (array_key_exists($field, $data)) {
                $role->{$field} = $data[$field];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $role->is_active = (bool) $data['is_active'];
        }
        $role->updated_by = $actor;
        $role->updated_at = now()->toDateTimeString();
        $role->save();

        return $role;
    }

    public function accountRoles(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage ?? (int) config('panel.pagination', 25), 100));
        $email = trim((string) ($filters['email'] ?? ''));
        $roleCode = (string) ($filters['role_code'] ?? '');
        $active = $filters['is_active'] ?? null;

        return AccountRole::query()
            ->with('role:id,code,name,priority,is_active')
            ->when($email !== '', fn ($query) => $query->where('email', 'like', "%{$email}%"))
            ->when($roleCode !== '', fn ($query) => $query->whereHas('role', fn ($inner) => $inner->where('code', $roleCode)))
            ->when($active !== null && $active !== '', fn ($query) => $query->where('is_active', (bool) $active))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findAccountRole(int $id): AccountRole
    {
        return AccountRole::query()->findOrFail($id);
    }

    public function assign(array $data, string $actor): AccountRole
    {
        $email = strtolower(trim($data['email']));
        $role = Role::query()->where('code', $data['role_code'])->firstOrFail();

        $row = AccountRole::query()->updateOrCreate(
            ['email' => $email, 'role_id' => $role->id],
            [
                'is_active' => (bool) ($data['is_active'] ?? true),
                'assigned_by' => $actor,
                'reason' => $data['reason'] ?? null,
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ]
        );

        $this->forgetCache($email);

        return $row->load('role:id,code,name,priority,is_active');
    }

    public function updateAccountRole(AccountRole $row, array $data): AccountRole
    {
        if (array_key_exists('is_active', $data)) {
            $row->is_active = (bool) $data['is_active'];
        }
        $row->updated_at = now()->toDateTimeString();
        $row->save();

        $this->forgetCache($row->email);

        return $row->load('role:id,code,name,priority,is_active');
    }

    public function removeAccountRole(AccountRole $row): void
    {
        $email = $row->email;
        $row->delete();
        $this->forgetCache($email);
    }

    public function preventSelfLockout(AccountRole $row, bool $deactivate): void
    {
        $current = strtolower((string) (auth()->user()?->email ?? ''));

        if (! $deactivate || strtolower($row->email) !== $current) {
            return;
        }

        $roleCode = strtolower((string) ($row->role?->code ?? ''));

        if (in_array($roleCode, (array) config('panel.admin_roles', []), true)) {
            throw ValidationException::withMessages([
                'is_active' => 'You cannot remove your own admin access.',
            ]);
        }
    }

    public function forgetCache(string $email): void
    {
        Cache::forget('access:roles:'.sha1(strtolower($email)));
    }
}
