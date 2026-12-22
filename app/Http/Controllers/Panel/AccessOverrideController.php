<?php

namespace App\Http\Controllers\Panel;

use App\Models\AccessOverride;
use App\Services\Admin\AccessOverrideService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccessOverrideController extends PanelController
{
    public function __construct(private readonly AccessOverrideService $overrides) {}

    public function index(Request $request): View
    {
        return view('admin.access-overrides.index', [
            'overrides' => $this->overrides->paginate($request->only(['search', 'is_active'])),
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    public function create(): View
    {
        return view('admin.access-overrides.form', [
            'override' => new AccessOverride([
                'rules' => ['subscription' => false, 'country' => false, 'account_active' => false],
                'is_active' => true,
            ]),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $row = $this->overrides->create($data, $this->actor());

        $this->audit('access_override.create', 'access_override', (string) $row->id, [
            'email' => $row->email,
            'rules' => $row->rules,
            'is_active' => $row->is_active,
        ]);

        return redirect()->route('panel.access-overrides.index')->with('status', 'Access override created.');
    }

    public function edit(int $id): View
    {
        return view('admin.access-overrides.form', [
            'override' => $this->overrides->find($id),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $row = $this->overrides->find($id);
        $before = $row->only(['email', 'rules', 'is_active', 'reason']);
        $data = $this->validated($request, true);
        $this->overrides->update($row, $data, $this->actor());

        $this->audit('access_override.update', 'access_override', (string) $row->id, [
            'before' => $before,
            'after' => $row->only(['email', 'rules', 'is_active', 'reason']),
        ]);

        return redirect()->route('panel.access-overrides.index')->with('status', 'Access override updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $row = $this->overrides->find($id);
        $email = $row->email;
        $this->overrides->delete($row);

        $this->audit('access_override.delete', 'access_override', (string) $id, ['email' => $email]);

        return redirect()->route('panel.access-overrides.index')->with('status', 'Access override deleted.');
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
}
