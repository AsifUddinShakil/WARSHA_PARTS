<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class UserService
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return User::query()
            ->search($filters['search'] ?? null)
            ->when(
                ! empty($filters['org_id']),
                function ($q) use ($filters) {
                    $q->where('org_id', $filters['org_id']);
                }
            )
            ->when(
                isset($filters['is_active']) && $filters['is_active'] !== '',
                function ($q) use ($filters) {
                    $q->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
                }
            )
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function find(int $id): User
    {
        return User::findOrFail($id);
    }

    public function create(array $data): User
    {
        $now = now()->toDateTimeString();

        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $data['updated_at'] = now()->toDateTimeString();

        $user->update($data);

        return $user->refresh();
    }

    public function delete(User $user): bool
    {
        return (bool) $user->delete();
    }

    public function toggleActive(User $user): User
    {
        return $this->update($user, ['is_active' => ! $user->is_active]);
    }
}
