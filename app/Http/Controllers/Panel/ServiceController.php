<?php

namespace App\Http\Controllers\Panel;

use App\Models\ApiService;
use App\Services\Admin\ServiceCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends PanelController
{
    public function __construct(private readonly ServiceCatalogService $services) {}

    public function index(Request $request): View
    {
        return view('admin.services.index', [
            'services' => $this->services->paginate($request->only(['search', 'is_active'])),
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    public function create(): View
    {
        return view('admin.services.form', [
            'service' => new ApiService(['is_active' => true]),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'service_key' => ['required', 'string', 'max:100', 'unique:api_services,service_key'],
            'service_name' => ['required', 'string', 'max:150'],
            'route_name' => ['nullable', 'string', 'max:150', 'unique:api_services,route_name'],
            'method' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        $service = $this->services->create($data, $this->actor());

        $this->audit('service.create', 'api_service', $service->service_key, [
            'service_name' => $service->service_name,
            'route_name' => $service->route_name,
        ]);

        return redirect()->route('panel.services.index')->with('status', 'Service created.');
    }

    public function edit(string $serviceKey): View
    {
        return view('admin.services.form', [
            'service' => $this->services->find($serviceKey),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, string $serviceKey): RedirectResponse
    {
        $service = $this->services->find($serviceKey);

        $data = $request->validate([
            'service_name' => ['required', 'string', 'max:150'],
            'route_name' => ['nullable', 'string', 'max:150', Rule::unique('api_services', 'route_name')->ignore($service->service_key, 'service_key')],
            'method' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        $before = $service->only(['service_name', 'route_name', 'method', 'is_active']);
        $this->services->update($service, $data, $this->actor());

        $this->audit('service.update', 'api_service', $service->service_key, [
            'before' => $before,
            'after' => $service->only(['service_name', 'route_name', 'method', 'is_active']),
        ]);

        return redirect()->route('panel.services.index')->with('status', 'Service updated.');
    }

    public function destroy(string $serviceKey): RedirectResponse
    {
        $service = $this->services->find($serviceKey);
        $this->services->delete($service);

        $this->audit('service.delete', 'api_service', $serviceKey);

        return redirect()->route('panel.services.index')->with('status', 'Service deleted.');
    }
}
