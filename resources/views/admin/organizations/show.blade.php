@extends('admin.layouts.app')

@section('title', $organization->name)
@section('subtitle', 'Organization detail · members, subscription, quotas and activity')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">{{ $organization->name }}</h2>
                <span @class([
                    'badge',
                    'badge-success' => $organization->state === 'active',
                    'badge-muted' => $organization->state === 'inactive',
                    'badge-danger' => $organization->state === 'archive',
                ])>{{ $organization->state }}</span>
                @if ($organization->name_ar)
                    <span class="text-sm text-slate-400" dir="rtl">{{ $organization->name_ar }}</span>
                @endif
            </div>
            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                <span class="mono">{{ $organization->org_id }}</span>
                @if ($organization->legacy_org_id)
                    <span>legacy: <span class="mono">{{ $organization->legacy_org_id }}</span></span>
                @endif
                <span>created {{ optional($organization->created_at)->format('Y-m-d') }}</span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('panel.organizations.edit', $organization->org_id) }}" class="btn btn-ghost btn-sm">Edit</a>
            <form method="POST" action="{{ route('panel.organizations.toggle-active', $organization->org_id) }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-ghost btn-sm">{{ $organization->state === 'active' ? 'Disable' : 'Enable' }}</button>
            </form>
            <form method="POST" action="{{ route('panel.organizations.destroy', $organization->org_id) }}" onsubmit="return confirm('Archive this organization and disable all accounts?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger btn-sm">Archive</button>
            </form>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Subscription --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Subscription</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Package token, expiry and quota snapshot</p>
                    </div>
                    @if ($current)
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('panel.organizations.subscriptions.renew', ['org' => $organization->org_id, 'subscription' => $current->id]) }}">
                                @csrf
                                <button class="btn btn-ghost btn-sm">Renew</button>
                            </form>
                            <form method="POST" action="{{ route('panel.organizations.subscriptions.rotate-token', ['org' => $organization->org_id, 'subscription' => $current->id]) }}">
                                @csrf
                                <button class="btn btn-ghost btn-sm">Rotate token</button>
                            </form>
                            <form method="POST" action="{{ route('panel.organizations.subscriptions.revoke', ['org' => $organization->org_id, 'subscription' => $current->id]) }}" onsubmit="return confirm('Revoke this subscription?')">
                                @csrf
                                <button class="btn btn-danger btn-sm">Revoke</button>
                            </form>
                        </div>
                    @endif
                </div>

                @if ($current)
                    <div class="grid gap-4 p-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <div class="label">Token (X-Org-Token)</div>
                            <div class="mono break-all rounded-lg bg-slate-50 p-3 text-xs text-slate-700 dark:bg-slate-800/60 dark:text-slate-200">{{ $current->token }}</div>
                        </div>
                        <div>
                            <div class="label">Package</div>
                            <div class="text-sm font-semibold">{{ $current->package?->name ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="label">Status</div>
                            <div class="text-sm">
                                <span @class([
                                    'badge',
                                    'badge-success' => $current->isUsable(),
                                    'badge-warning' => $current->status === 'active' && ! $current->isUsable(),
                                    'badge-danger' => in_array($current->status, ['revoked', 'suspended'], true),
                                ])>{{ $current->status }}</span>
                                @if (! $current->isUsable())
                                    <span class="ms-1 text-xs text-danger-600 dark:text-red-300">{{ $current->isExpired() ? 'expired' : 'not usable' }}</span>
                                @endif
                            </div>
                        </div>
                        <div>
                            <div class="label">Start</div>
                            <div class="text-sm">{{ optional($current->dt_start)->format('Y-m-d') ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="label">Expires</div>
                            <div class="text-sm">{{ optional($current->dt_expire)->format('Y-m-d') ?? '—' }}</div>
                        </div>

                        <div class="sm:col-span-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                            <form method="POST" action="{{ route('panel.organizations.subscriptions.update', ['org' => $organization->org_id, 'subscription' => $current->id]) }}" class="grid gap-3 sm:grid-cols-4">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label class="label" for="status">Status</label>
                                    <select id="status" name="status" class="input">
                                        @foreach (\App\Models\OrgSubscription::statuses() as $status)
                                            <option value="{{ $status }}" @selected($current->status === $status)>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label" for="dt_start">Start</label>
                                    <input id="dt_start" type="date" name="dt_start" value="{{ optional($current->dt_start)->format('Y-m-d') }}" class="input">
                                </div>
                                <div>
                                    <label class="label" for="dt_expire">Expires</label>
                                    <input id="dt_expire" type="date" name="dt_expire" value="{{ optional($current->dt_expire)->format('Y-m-d') }}" class="input" required>
                                </div>
                                <div class="flex items-end">
                                    <button class="btn btn-primary w-full">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="p-5 text-sm text-slate-500 dark:text-slate-400">No subscription yet. Create one below to issue a token.</div>
                @endif

                <div class="border-t border-slate-200 p-5 dark:border-slate-800">
                    <h4 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">New subscription</h4>
                    <form method="POST" action="{{ route('panel.organizations.subscriptions.store', $organization->org_id) }}" class="grid gap-3 sm:grid-cols-5">
                        @csrf
                        <div class="sm:col-span-2">
                            <label class="label" for="package_id">Package</label>
                            <select id="package_id" name="package_id" class="input" required>
                                <option value="">Select package</option>
                                @foreach ($packages as $package)
                                    <option value="{{ $package->id }}">{{ $package->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="new_dt_start">Start</label>
                            <input id="new_dt_start" type="date" name="dt_start" value="{{ now()->toDateString() }}" class="input">
                        </div>
                        <div>
                            <label class="label" for="new_dt_expire">Expires</label>
                            <input id="new_dt_expire" type="date" name="dt_expire" value="{{ now()->addYear()->toDateString() }}" class="input" required>
                        </div>
                        <div class="flex items-end">
                            <button class="btn btn-primary w-full">Create</button>
                        </div>
                    </form>
                </div>

                @if ($history->isNotEmpty())
                    <div class="border-t border-slate-200 dark:border-slate-800">
                        <div class="px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">History</div>
                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Package</th>
                                        <th>Status</th>
                                        <th>Expires</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($history as $row)
                                        <tr>
                                            <td class="mono text-xs">{{ $row->id }}</td>
                                            <td class="text-sm">{{ $row->package?->name ?? '—' }}</td>
                                            <td><span @class(['badge', 'badge-success' => $row->status === 'active', 'badge-muted' => $row->status !== 'active'])>{{ $row->status }}</span></td>
                                            <td class="text-xs">{{ optional($row->dt_expire)->format('Y-m-d') }}</td>
                                            <td class="text-xs text-slate-400">{{ optional($row->created_at)->format('Y-m-d H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Quotas --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Service quotas</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Only successful requests consume a unit. Empty total means unlimited.</p>
                    </div>
                    @if ($current)
                        <form method="POST" action="{{ route('panel.organizations.subscriptions.quotas.reset', ['org' => $organization->org_id, 'subscription' => $current->id]) }}" onsubmit="return confirm('Reset usage for every service?')">
                            @csrf
                            <button class="btn btn-ghost btn-sm">Reset all usage</button>
                        </form>
                    @endif
                </div>

                @if (! $current)
                    <div class="p-5 text-sm text-slate-500 dark:text-slate-400">Create a subscription to configure quotas.</div>
                @else
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($quota as $serviceKey => $row)
                            <div class="grid gap-3 p-4 lg:grid-cols-[1fr_auto]">
                                <div>
                                    <div class="mono text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $serviceKey }}</div>
                                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                        <span>Used <strong>{{ $row['quota_used'] }}</strong></span>
                                        <span>Total <strong>{{ $row['quota_total'] ?? '∞' }}</strong></span>
                                        <span>Remaining <strong>{{ $row['quota_remaining'] ?? '∞' }}</strong></span>
                                        <span>Status <strong>{{ $row['status'] }}</strong></span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-end gap-2">
                                    <form method="POST" action="{{ route('panel.organizations.subscriptions.services.update', ['org' => $organization->org_id, 'subscription' => $current->id, 'serviceKey' => $serviceKey]) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label class="label" for="quota_{{ $loop->index }}">Total</label>
                                            <input id="quota_{{ $loop->index }}" name="quota_total" value="{{ $row['quota_total'] }}" class="input w-24" placeholder="∞">
                                        </div>
                                        <div>
                                            <label class="label" for="status_{{ $loop->index }}">Status</label>
                                            <select id="status_{{ $loop->index }}" name="status" class="input w-28">
                                                @foreach (['active', 'inactive', 'suspended'] as $status)
                                                    <option value="{{ $status }}" @selected($row['status'] === $status)>{{ $status }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <input type="hidden" name="counts_against_quota" value="0">
                                        <label class="mb-2 flex items-center gap-1 text-xs text-slate-600 dark:text-slate-300">
                                            <input type="checkbox" name="counts_against_quota" value="1" @checked($row['counts_against_quota']) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                            Count
                                        </label>
                                        <button class="btn btn-primary btn-sm mb-0.5">Save</button>
                                    </form>
                                    <form method="POST" action="{{ route('panel.organizations.subscriptions.services.reset', ['org' => $organization->org_id, 'subscription' => $current->id, 'serviceKey' => $serviceKey]) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm">Reset</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-5 text-sm text-slate-500 dark:text-slate-400">No service quotas configured for this subscription.</div>
                        @endforelse
                    </div>

                    @php
                        $available = $services->reject(fn ($service) => array_key_exists($service->service_key, $quota));
                    @endphp
                    @if ($available->isNotEmpty())
                        <div class="border-t border-slate-200 p-5 dark:border-slate-800">
                            <h4 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Grant another service</h4>
                            <form method="POST" action="{{ route('panel.organizations.subscriptions.services.update', ['org' => $organization->org_id, 'subscription' => $current->id, 'serviceKey' => '__service__']) }}"
                                  onsubmit="this.action = this.action.replace('__service__', encodeURIComponent(this.service_key.value))"
                                  class="flex flex-wrap items-end gap-3">
                                @csrf
                                @method('PATCH')
                                <div class="min-w-[16rem]">
                                    <label class="label" for="service_key">Service</label>
                                    <select id="service_key" name="service_key" class="input" required>
                                        @foreach ($available as $service)
                                            <option value="{{ $service->service_key }}">{{ $service->service_name }} ({{ $service->service_key }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label" for="grant_quota">Total</label>
                                    <input id="grant_quota" name="quota_total" class="input w-28" placeholder="∞">
                                </div>
                                <input type="hidden" name="status" value="active">
                                <input type="hidden" name="counts_against_quota" value="1">
                                <button class="btn btn-primary">Grant</button>
                            </form>
                        </div>
                    @endif
                @endif
            </div>

            {{-- Activity --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Activity</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Separate org activity log · quota, auth and admin events</p>
                    </div>
                </div>

                <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                    <form method="GET" action="{{ route('panel.organizations.show', $organization->org_id) }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                        <div>
                            <label class="label" for="service_key_filter">Service</label>
                            <input id="service_key_filter" name="service_key" value="{{ $activityFilters['service_key'] ?? '' }}" class="input mono" placeholder="part-pricing.request">
                        </div>
                        <div>
                            <label class="label" for="event">Event</label>
                            <input id="event" name="event" value="{{ $activityFilters['event'] ?? '' }}" class="input" placeholder="quota_consumed">
                        </div>
                        <div>
                            <label class="label" for="result">Result</label>
                            <select id="result" name="result" class="input">
                                <option value="">All</option>
                                <option value="success" @selected(($activityFilters['result'] ?? '') === 'success')>Success</option>
                                <option value="failure" @selected(($activityFilters['result'] ?? '') === 'failure')>Failure</option>
                            </select>
                        </div>
                        <div>
                            <label class="label" for="account">Account</label>
                            <input id="account" name="account" value="{{ $activityFilters['account'] ?? '' }}" class="input" placeholder="partner@example.com">
                        </div>
                        <div class="flex items-end gap-2">
                            <button class="btn btn-primary" type="submit">Filter</button>
                            <a href="{{ route('panel.organizations.show', $organization->org_id) }}" class="btn btn-ghost">Reset</a>
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Event</th>
                                <th>Service</th>
                                <th>Account</th>
                                <th>Quota</th>
                                <th>Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($activity as $log)
                                <tr>
                                    <td class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</td>
                                    <td class="mono text-xs">{{ $log->event }}</td>
                                    <td class="mono text-xs">{{ $log->service_key ?? '—' }}</td>
                                    <td class="text-xs">{{ $log->org_account_email ?? '—' }}</td>
                                    <td class="text-xs">
                                        @if ($log->quota_before !== null || $log->quota_after !== null)
                                            {{ $log->quota_before ?? '—' }} → {{ $log->quota_after ?? '—' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <span @class(['badge', 'badge-success' => $log->result === 'success', 'badge-danger' => $log->result !== 'success'])>{{ $log->result }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">No activity recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($activity->hasPages())
                    <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                        {{ $activity->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Members --}}
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Members</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $accounts->count() }} partner accounts</p>
                    </div>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($accounts as $account)
                        <div class="p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $account->email }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $account->name ?: '—' }}</div>
                                </div>
                                <span @class(['badge', 'badge-success' => $account->enable, 'badge-muted' => ! $account->enable])>{{ $account->enable ? 'enabled' : 'disabled' }}</span>
                            </div>
                            <div class="mt-2 flex items-center gap-2">
                                <form method="POST" action="{{ route('panel.organizations.accounts.update', ['org' => $organization->org_id, 'account' => $account->id]) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="enable" value="0">
                                    <input type="checkbox" name="enable" value="1" @checked($account->enable) class="h-4 w-4 rounded border-slate-300 text-brand-600" onchange="this.form.submit()">
                                    <span class="text-xs text-slate-500 dark:text-slate-400">Enabled</span>
                                </form>
                                <form method="POST" action="{{ route('panel.organizations.accounts.destroy', ['org' => $organization->org_id, 'account' => $account->id]) }}" onsubmit="return confirm('Disable this account?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-ghost btn-sm">Disable</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-sm text-slate-500 dark:text-slate-400">No members yet.</div>
                    @endforelse
                </div>

                <div class="border-t border-slate-200 p-4 dark:border-slate-800">
                    <form method="POST" action="{{ route('panel.organizations.accounts.store', $organization->org_id) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="label" for="email">Email</label>
                            <input id="email" name="email" type="email" class="input" placeholder="partner@example.com" required>
                        </div>
                        <div>
                            <label class="label" for="member_name">Name</label>
                            <input id="member_name" name="name" class="input" placeholder="Optional">
                        </div>
                        <div>
                            <label class="label" for="mobile">Mobile</label>
                            <input id="mobile" name="mobile" class="input" placeholder="Optional">
                        </div>
                        <input type="hidden" name="enable" value="1">
                        <button class="btn btn-primary w-full">Add member</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
