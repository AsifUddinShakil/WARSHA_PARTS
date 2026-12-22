<?php

namespace App\Http\Controllers\Panel;

use App\Services\Admin\RoleAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends PanelController
{
    public function __construct(private readonly RoleAssignmentService $roles) {}

    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => $this->roles->roles(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $role = $this->roles->findRole($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
            'priority' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $role->code === 'super_admin' ? true : $request->boolean('is_active');

        $before = $role->only(['name', 'description', 'priority', 'is_active']);
        $this->roles->updateRole($role, $data, $this->actor());

        $this->audit('role.update', 'role', (string) $role->id, [
            'before' => $before,
            'after' => $role->only(['name', 'description', 'priority', 'is_active']),
        ]);

        return back()->with('status', "Role {$role->name} updated.");
    }
}
