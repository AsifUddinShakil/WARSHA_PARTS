<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends ResponseController
{
    public function __construct(private readonly UserService $service) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));

        $users = $this->service->paginate(
            $request->only(['search', 'org_id', 'is_active']),
            $perPage
        );

        return $this->paginated($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        return $this->created(
            $this->service->create($request->validated()),
            'User created successfully'
        );
    }

    public function show(User $user): JsonResponse
    {
        return $this->success($user);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        return $this->success(
            $this->service->update($user, $request->validated()),
            'User updated successfully'
        );
    }

    public function destroy(User $user): JsonResponse
    {
        $this->service->delete($user);

        return $this->success(null, 'User deleted successfully');
    }

    public function toggleActive(User $user): JsonResponse
    {
        return $this->success($this->service->toggleActive($user), 'User status updated');
    }
}
