<?php

namespace App\Http\Controllers\Panel;

use App\Services\Admin\ServiceCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DependencyController extends PanelController
{
    public function __construct(private readonly ServiceCatalogService $services) {}

    public function index(Request $request): View
    {
        return view('admin.dependencies.index', [
            'dependencies' => $this->services->dependencies($request->only(['parent', 'child', 'is_active'])),
            'services' => $this->services->all(),
            'filters' => $request->only(['parent', 'child', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'parent_service_key' => ['required', 'string', 'exists:api_services,service_key'],
            'child_service_key' => ['required', 'string', 'exists:api_services,service_key'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        $row = $this->services->createDependency($data);

        $this->audit('service_dependency.create', 'api_service_dependency', (string) $row->id, [
            'parent' => $row->parent_service_key,
            'child' => $row->child_service_key,
        ]);

        return redirect()->route('panel.dependencies.index')->with('status', 'Dependency saved.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $row = $this->services->findDependency($id);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $this->services->updateDependency($row, $data);

        $this->audit('service_dependency.toggle', 'api_service_dependency', (string) $row->id, [
            'is_active' => $row->is_active,
        ]);

        return redirect()->route('panel.dependencies.index')->with('status', 'Dependency updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $row = $this->services->findDependency($id);
        $parent = $row->parent_service_key;
        $child = $row->child_service_key;
        $this->services->deleteDependency($row);

        $this->audit('service_dependency.delete', 'api_service_dependency', (string) $id, [
            'parent' => $parent,
            'child' => $child,
        ]);

        return redirect()->route('panel.dependencies.index')->with('status', 'Dependency deleted.');
    }
}
