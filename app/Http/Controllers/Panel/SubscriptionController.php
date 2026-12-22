<?php

namespace App\Http\Controllers\Panel;

use App\Models\Subscription;
use App\Services\Admin\ServiceCatalogService;
use App\Services\Admin\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends PanelController
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly ServiceCatalogService $services,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.subscriptions.index', [
            'subscriptions' => $this->subscriptions->paginate($request->only(['account', 'service_key', 'is_active', 'expired'])),
            'services' => $this->services->all(),
            'filters' => $request->only(['account', 'service_key', 'is_active', 'expired']),
        ]);
    }

    public function create(): View
    {
        return view('admin.subscriptions.form', [
            'subscription' => new Subscription([
                'dt_start' => now()->toDateString(),
                'dt_expire' => now()->addYear()->toDateString(),
                'is_active' => true,
            ]),
            'services' => $this->services->all(),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active', true);

        $row = $this->subscriptions->save($data, $this->actor());

        $this->audit('subscription.save', 'subscription', (string) $row->id, [
            'account' => $row->account,
            'service_key' => $row->service_key,
            'dt_expire' => (string) $row->dt_expire,
        ]);

        return redirect()->route('panel.subscriptions.index')->with('status', 'Subscription saved.');
    }

    public function edit(int $id): View
    {
        return view('admin.subscriptions.form', [
            'subscription' => $this->subscriptions->find($id),
            'services' => $this->services->all(),
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $row = $this->subscriptions->find($id);
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');

        $before = $row->only(['account', 'service_key', 'dt_start', 'dt_expire', 'is_active', 'note']);
        $this->subscriptions->save($data, $this->actor(), $row);

        $this->audit('subscription.update', 'subscription', (string) $row->id, [
            'before' => $before,
            'after' => $row->only(['account', 'service_key', 'dt_start', 'dt_expire', 'is_active', 'note']),
        ]);

        return redirect()->route('panel.subscriptions.index')->with('status', 'Subscription updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $row = $this->subscriptions->find($id);
        $this->subscriptions->delete($row);

        $this->audit('subscription.delete', 'subscription', (string) $id, [
            'account' => $row->account,
            'service_key' => $row->service_key,
        ]);

        return redirect()->route('panel.subscriptions.index')->with('status', 'Subscription deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'account' => ['required', 'email', 'max:150'],
            'service_key' => ['required', 'string', 'max:100', 'exists:api_services,service_key'],
            'dt_start' => ['nullable', 'date'],
            'dt_expire' => ['required', 'date', 'after_or_equal:dt_start'],
            'is_active' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
