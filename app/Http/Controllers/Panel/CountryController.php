<?php

namespace App\Http\Controllers\Panel;

use App\Services\Admin\CountryPolicyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CountryController extends PanelController
{
    public function __construct(private readonly CountryPolicyService $countries) {}

    public function index(Request $request): View
    {
        return view('admin.countries.index', [
            'countries' => $this->countries->paginate($request->only(['search', 'status'])),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $country = $this->countries->find($code);
        $before = $country->only(['name_en', 'name_ar', 'is_active']);
        $data['is_active'] = $request->boolean('is_active');
        $this->countries->update($country, $data, $this->actor());

        $this->audit('country.update', 'country', $country->code, [
            'before' => $before,
            'after' => $country->only(['name_en', 'name_ar', 'is_active']),
        ]);

        return $this->back("Country {$country->code} updated.");
    }

    public function toggle(string $code): RedirectResponse
    {
        $country = $this->countries->toggle($this->countries->find($code), $this->actor());

        $this->audit('country.toggle', 'country', $country->code, [
            'is_active' => $country->is_active,
        ]);

        return $this->back("Country {$country->code} is now ".($country->is_active ? 'active' : 'inactive').'.');
    }
}
