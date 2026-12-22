<?php

namespace App\Http\Controllers\Panel;

use App\Services\Admin\RoleAssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountRoleController extends PanelController
{
    public function __construct(private readonly RoleAssignmentService $roles) {}

    public function index(Request $request): View
    {
        return view('admin.account-roles.index', [
            'assignments' => $this->roles->accountRoles($request->only(['email', 'role_code', 'is_active'])),
            'roles' => $this->roles->roles(),
            'filters' => $request->only(['email', 'role_code', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'role_code' => ['required', 'string', 'exists:roles,code'],
            'is_active' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        $row = $this->roles->assign($data, $this->actor());

        $this->audit('account_role.assign', 'account_role', (string) $row->id, [
            'email' => $row->email,
            'role' => $row->role?->code,
        ]);

        return redirect()->route('panel.account-roles.index')->with('status', 'Role assigned.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $row = $this->roles->findAccountRole($id);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        if (! $data['is_active']) {
            $this->roles->preventSelfLockout($row, true);
        }

        $this->roles->updateAccountRole($row, $data);

        $this->audit('account_role.update', 'account_role', (string) $row->id, [
            'email' => $row->email,
            'is_active' => $row->is_active,
        ]);

        return redirect()->route('panel.account-roles.index')->with('status', 'Account role updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $row = $this->roles->findAccountRole($id);
        $this->roles->preventSelfLockout($row, true);

        $email = $row->email;
        $this->roles->removeAccountRole($row);

        $this->audit('account_role.remove', 'account_role', (string) $id, ['email' => $email]);

        return redirect()->route('panel.account-roles.index')->with('status', 'Account role removed.');
    }
}
