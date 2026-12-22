<?php

namespace App\Http\Controllers\Panel;

use App\Models\ApiService;
use App\Models\Org;
use App\Models\OrgAccount;
use App\Models\OrgSubscription;
use App\Services\Org\OrgActivityLogger;
use App\Services\Org\OrgQuotaService;
use App\Services\Org\OrgService;
use App\Services\Org\OrgSubscriptionService;
use App\Services\Org\PackageCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends PanelController
{
    public function __construct(
        private readonly OrgService $orgs,
        private readonly OrgSubscriptionService $subscriptions,
        private readonly OrgQuotaService $quota,
        private readonly OrgActivityLogger $activity,
        private readonly PackageCatalogService $packages,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.organizations.index', [
            'organizations' => $this->orgs->paginate($request->only(['search', 'state'])),
            'filters' => $request->only(['search', 'state']),
            'counts' => $this->orgs->counts(),
        ]);
    }

    public function create(): View
    {
        return view('admin.organizations.form', [
            'organization' => new Org,
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateOrg($request);
        $org = $this->orgs->create($data, $this->actor());

        $this->audit('organization.create', 'org', $org->org_id, ['name' => $org->name]);

        return redirect()
            ->route('panel.organizations.show', $org->org_id)
            ->with('status', 'Organization created.');
    }

    public function show(Request $request, Org $org): View
    {
        $current = $org->currentSubscription();

        return view('admin.organizations.show', [
            'organization' => $org,
            'accounts' => $org->accounts()->orderBy('email')->get(),
            'current' => $current,
            'quota' => $current ? $this->quota->summary($current->id) : [],
            'history' => $org->subscriptions()->with('package')->orderByDesc('id')->limit(20)->get(),
            'activity' => $this->activity->paginateForOrg($org->org_id, [
                'service_key' => $request->query('service_key', ''),
                'event' => $request->query('event', ''),
                'result' => $request->query('result', ''),
                'account' => $request->query('account', ''),
            ], 25, 'activity_page'),
            'activityFilters' => $request->only(['service_key', 'event', 'result', 'account']),
            'packages' => $this->packages->allActive(),
            'services' => ApiService::query()->orderBy('service_name')->get(),
        ]);
    }

    public function edit(Org $org): View
    {
        return view('admin.organizations.form', [
            'organization' => $org,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Org $org): RedirectResponse
    {
        $data = $this->validateOrg($request);
        $this->orgs->update($org, $data, $this->actor());

        $this->audit('organization.update', 'org', $org->org_id, ['fields' => array_keys($data)]);

        return redirect()
            ->route('panel.organizations.show', $org->org_id)
            ->with('status', 'Organization updated.');
    }

    public function destroy(Org $org): RedirectResponse
    {
        $this->orgs->archive($org, $this->actor());

        $this->audit('organization.archive', 'org', $org->org_id);

        return redirect()
            ->route('panel.organizations.index')
            ->with('status', 'Organization archived and all accounts disabled.');
    }

    public function toggleActive(Org $org): RedirectResponse
    {
        $state = $org->state === 'active' ? 'inactive' : 'active';
        $this->orgs->update($org, ['state' => $state], $this->actor());

        $this->audit('organization.state', 'org', $org->org_id, ['state' => $state]);

        return $this->back("Organization marked {$state}.");
    }

    // ---------- Accounts ----------

    public function storeAccount(Request $request, Org $org): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150', 'unique:org_accounts,email'],
            'name' => ['nullable', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'enable' => ['nullable', 'boolean'],
        ]);
        $data['enable'] = $request->boolean('enable', true);

        $account = $this->orgs->createAccount($org, $data, $this->actor());

        $this->audit('org_account.create', 'org_account', (string) $account->id, [
            'org_id' => $org->org_id,
            'email' => $account->email,
        ]);

        return $this->back('Organization account added.');
    }

    public function updateAccount(Request $request, Org $org, int $account): RedirectResponse
    {
        $row = OrgAccount::query()->where('org_id', $org->org_id)->findOrFail($account);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'enable' => ['nullable', 'boolean'],
        ]);
        $data['enable'] = $request->boolean('enable');

        $this->orgs->updateAccount($row, $data, $this->actor());

        $this->audit('org_account.update', 'org_account', (string) $row->id, ['email' => $row->email]);

        return $this->back('Organization account updated.');
    }

    public function destroyAccount(Org $org, int $account): RedirectResponse
    {
        $row = OrgAccount::query()->where('org_id', $org->org_id)->findOrFail($account);
        $this->orgs->disableAccount($row, $this->actor());

        $this->audit('org_account.disable', 'org_account', (string) $row->id, ['email' => $row->email]);

        return $this->back('Organization account disabled.');
    }

    // ---------- Subscription & quota ----------

    public function storeSubscription(Request $request, Org $org): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'dt_start' => ['nullable', 'date'],
            'dt_expire' => ['required', 'date', 'after_or_equal:dt_start'],
            'token' => ['nullable', 'string', 'max:191', 'unique:org_subscriptions,token'],
            'status' => ['nullable', 'string', 'in:active,expired,revoked,suspended'],
        ]);

        $subscription = $this->subscriptions->create($org, $data, $this->actor());

        $this->activity->administrative($org->org_id, $subscription->id, 'subscription_created', 'success', null, [
            'package_id' => $subscription->package_id,
        ], $this->actor());
        $this->audit('org_subscription.create', 'org_subscription', (string) $subscription->id, [
            'org_id' => $org->org_id,
            'package_id' => $subscription->package_id,
        ]);

        return $this->back('Organization subscription created.');
    }

    public function updateSubscription(Request $request, Org $org, OrgSubscription $subscription): RedirectResponse
    {
        $this->ensureBelongs($org, $subscription);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:active,expired,revoked,suspended'],
            'dt_start' => ['nullable', 'date'],
            'dt_expire' => ['required', 'date'],
        ]);

        $this->subscriptions->update($subscription, $data, $this->actor());

        $this->activity->administrative($org->org_id, $subscription->id, 'subscription_updated', 'success', null, $data, $this->actor());
        $this->audit('org_subscription.update', 'org_subscription', (string) $subscription->id, $data);

        return $this->back('Organization subscription updated.');
    }

    public function renewSubscription(Org $org, OrgSubscription $subscription): RedirectResponse
    {
        $this->ensureBelongs($org, $subscription);

        $renewed = $this->subscriptions->renew($subscription, [], $this->actor());

        $this->activity->administrative($org->org_id, $renewed->id, 'subscription_renewed', 'success', null, [
            'previous_id' => $subscription->id,
        ], $this->actor());
        $this->audit('org_subscription.renew', 'org_subscription', (string) $renewed->id);

        return $this->back('Organization subscription renewed.');
    }

    public function revokeSubscription(Org $org, OrgSubscription $subscription): RedirectResponse
    {
        $this->ensureBelongs($org, $subscription);

        $this->subscriptions->revoke($subscription, $this->actor());

        $this->activity->administrative($org->org_id, $subscription->id, 'subscription_revoked', 'success', null, [], $this->actor());
        $this->audit('org_subscription.revoke', 'org_subscription', (string) $subscription->id);

        return $this->back('Organization subscription revoked.');
    }

    public function rotateToken(Org $org, OrgSubscription $subscription): RedirectResponse
    {
        $this->ensureBelongs($org, $subscription);

        $this->subscriptions->rotateToken($subscription, $this->actor());

        $this->activity->administrative($org->org_id, $subscription->id, 'token_rotated', 'success', null, [], $this->actor());
        $this->audit('org_subscription.rotate_token', 'org_subscription', (string) $subscription->id);

        return $this->back('Organization token rotated.');
    }

    public function updateQuota(Request $request, Org $org, OrgSubscription $subscription, string $serviceKey): RedirectResponse
    {
        $this->ensureBelongs($org, $subscription);

        $data = $request->validate([
            'quota_total' => ['nullable', 'integer', 'min:0'],
            'counts_against_quota' => ['nullable', 'boolean'],
            'status' => ['required', 'string', 'in:active,inactive,suspended'],
        ]);
        $data['counts_against_quota'] = $request->boolean('counts_against_quota', true);

        $this->subscriptions->setServiceQuota($subscription, $serviceKey, $data, $this->actor());

        $this->activity->administrative($org->org_id, $subscription->id, 'quota_updated', 'success', $serviceKey, $data, $this->actor());
        $this->audit('org_subscription.quota', 'org_subscription', (string) $subscription->id, [
            'service_key' => $serviceKey,
        ] + $data);

        return $this->back('Service quota updated.');
    }

    public function resetQuota(Org $org, OrgSubscription $subscription, string $serviceKey): RedirectResponse
    {
        $this->ensureBelongs($org, $subscription);

        $row = $subscription->services()->where('service_key', $serviceKey)->firstOrFail();
        $this->quota->resetUsage($row);

        $this->activity->administrative($org->org_id, $subscription->id, 'quota_reset', 'success', $serviceKey, [], $this->actor());
        $this->audit('org_subscription.quota_reset', 'org_subscription', (string) $subscription->id, [
            'service_key' => $serviceKey,
        ]);

        return $this->back('Service quota usage reset.');
    }

    public function resetAllQuotas(Org $org, OrgSubscription $subscription): RedirectResponse
    {
        $this->ensureBelongs($org, $subscription);

        $this->subscriptions->resetAllUsage($subscription, $this->actor());

        $this->activity->administrative($org->org_id, $subscription->id, 'quota_reset', 'success', null, [], $this->actor());
        $this->audit('org_subscription.quota_reset_all', 'org_subscription', (string) $subscription->id);

        return $this->back('All service quotas reset.');
    }

    private function validateOrg(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'state' => ['required', 'string', 'in:active,inactive,archive'],
        ]);
    }

    private function ensureBelongs(Org $org, OrgSubscription $subscription): void
    {
        abort_unless($subscription->org_id === $org->org_id, 404);
    }
}
