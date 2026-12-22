<?php

namespace App\Http\Controllers\Panel;

use App\Models\ApiService;
use App\Models\Package;
use App\Services\Org\PackageCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends PanelController
{
    public function __construct(private readonly PackageCatalogService $packages) {}

    public function index(Request $request): View
    {
        return view('admin.packages.index', [
            'packages' => $this->packages->paginate($request->only(['search', 'is_active'])),
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.form', [
            'package' => new Package,
            'mode' => 'create',
            'serviceRows' => [],
            'services' => ApiService::query()->orderBy('service_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePackage($request);
        $package = $this->packages->save($data, $this->actor());

        $this->audit('package.create', 'package', (string) $package->id, ['name' => $package->name]);

        return redirect()
            ->route('panel.packages.edit', $package->id)
            ->with('status', 'Package created. Add services and quotas below.');
    }

    public function edit(Package $package): View
    {
        return view('admin.packages.form', [
            'package' => $package,
            'mode' => 'edit',
            'serviceRows' => $this->packages->serviceRows($package),
            'services' => ApiService::query()->orderBy('service_name')->get(),
        ]);
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $data = $this->validatePackage($request);
        $this->packages->save($data, $this->actor(), $package);

        $this->audit('package.update', 'package', (string) $package->id, ['fields' => array_keys($data)]);

        return $this->back('Package updated.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        $this->packages->delete($package);

        $this->audit('package.delete', 'package', (string) $package->id, ['name' => $package->name]);

        return redirect()
            ->route('panel.packages.index')
            ->with('status', 'Package deleted.');
    }

    public function syncServices(Request $request, Package $package): RedirectResponse
    {
        $rows = (array) $request->input('services', []);
        $normalized = [];

        foreach ($rows as $serviceKey => $row) {
            $normalized[] = [
                'service_key' => $serviceKey,
                'quota_total' => $row['quota_total'] ?? null,
                'counts_against_quota' => ! empty($row['counts_against_quota']),
                'is_active' => ! empty($row['is_active']),
            ];
        }

        $this->packages->syncServices($package, $normalized, $this->actor());

        $this->audit('package.services', 'package', (string) $package->id, ['services' => count($normalized)]);

        return $this->back('Package services and quotas saved.');
    }

    public function fields(Package $package, string $serviceKey): View
    {
        return view('admin.packages.fields', [
            'package' => $package,
            'serviceKey' => $serviceKey,
            'matrix' => $this->packages->fieldMatrix($package, $serviceKey),
        ]);
    }

    public function saveFields(Request $request, Package $package, string $serviceKey): RedirectResponse
    {
        $this->packages->saveFieldMatrix($package, $serviceKey, (array) $request->input('visible', []), $this->actor());

        $this->audit('package.fields', 'package', (string) $package->id, ['service_key' => $serviceKey]);

        return $this->back('Package field visibility saved.');
    }

    private function validatePackage(Request $request): array
    {
        $package = $request->route('package');

        $nameRule = Rule::unique('packages', 'name');
        if ($package instanceof Package) {
            $nameRule = $nameRule->ignore($package->id);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', $nameRule],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
