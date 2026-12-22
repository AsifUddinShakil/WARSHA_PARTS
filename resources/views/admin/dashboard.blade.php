@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Access control at a glance')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Active countries" :value="$countries['active']" :hint="$countries['total'] . ' total · ' . $countries['inactive'] . ' inactive'" tone="brand" />
        <x-stat label="Active subscriptions" :value="$subscriptions['active']" :hint="$subscriptions['expiring'] . ' expiring in 30 days · ' . $subscriptions['expired'] . ' expired'" tone="success" />
        <x-stat label="Access overrides" :value="$overrides['active']" :hint="$overrides['total'] . ' total rules configured'" tone="gold" />
        <x-stat label="Denied requests (24h)" :value="$logs['denied_24h']" :hint="$logs['total_24h'] . ' requests · ' . $logs['errors_24h'] . ' server errors'" tone="danger" />
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Organizations" :value="$organizations['active']" :hint="$organizations['total'] . ' total · partner realm'" tone="brand" />
        <x-stat label="Expiring org subscriptions" :value="$organizations['expiring']" hint="Within the next 30 days" tone="gold" />
        <x-stat label="Org activity (24h)" :value="$organizations['activity_24h']" hint="Quota, auth and admin events" tone="success" />
        <x-stat label="Active packages" :value="$organizations['packages']" hint="Quota templates for organizations" tone="brand" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Recent API requests</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Latest calls through the access pipeline</p>
                </div>
                <a href="{{ route('panel.logs.index') }}" class="btn btn-ghost btn-sm">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Service</th>
                            <th>Account</th>
                            <th>Status</th>
                            <th>Denied by</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLogs as $log)
                            <tr>
                                <td class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">{{ $log->created_at ? \Illuminate\Support\Carbon::parse($log->created_at)->format('M d, H:i:s') : '—' }}</td>
                                <td>
                                    <a href="{{ route('panel.logs.show', $log->id) }}" class="font-semibold text-brand-700 hover:underline dark:text-brand-300">
                                        {{ $log->service_name ?: $log->service_key ?: $log->route_name ?: '—' }}
                                    </a>
                                    <div class="mono">{{ $log->method }} {{ $log->path }}</div>
                                </td>
                                <td class="text-xs">{{ $log->account ?: '—' }}</td>
                                <td>
                                    <span @class(['badge', 'badge-success' => $log->status_code < 400, 'badge-danger' => $log->status_code >= 400])>{{ $log->status_code }}</span>
                                </td>
                                <td class="text-xs">
                                    @if ($log->denied_by)
                                        <span class="badge badge-danger">{{ $log->denied_by }}</span>
                                    @else
                                        <span class="badge badge-success">granted</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">No API requests logged yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Organization subscriptions</h2>
                    <a href="{{ route('panel.org-subscriptions.index') }}" class="btn btn-ghost btn-sm">View all</a>
                </div>
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($orgSubscriptions as $subscription)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <a href="{{ route('panel.organizations.show', $subscription->org_id) }}" class="block truncate text-sm font-semibold text-brand-700 hover:underline dark:text-brand-300">
                                    {{ $subscription->org?->name ?? $subscription->org_id }}
                                </a>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $subscription->package?->name ?? 'No package' }}</div>
                            </div>
                            <span class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">{{ optional($subscription->dt_expire)->format('Y-m-d') }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-sm text-slate-500 dark:text-slate-400">No active organization subscriptions.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Services</h2>
                    <a href="{{ route('panel.services.index') }}" class="btn btn-ghost btn-sm">Manage</a>
                </div>
                <div class="space-y-3 p-5">
                    <div class="flex items-baseline justify-between">
                        <span class="text-sm text-slate-500 dark:text-slate-400">Total</span>
                        <span class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ $services['total'] }}</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        @php $ratio = $services['total'] > 0 ? round($services['active'] / $services['total'] * 100) : 0; @endphp
                        <div class="h-full rounded-full bg-brand-500" style="width: {{ $ratio }}%"></div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $services['active'] }} active · {{ $ratio }}% of catalog</p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Roles</h2>
                    <a href="{{ route('panel.roles.index') }}" class="btn btn-ghost btn-sm">Manage</a>
                </div>
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($roles as $role)
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div>
                                <div class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $role->name }}</div>
                                <div class="mono">{{ $role->code }}</div>
                            </div>
                            <span @class(['badge', 'badge-success' => $role->is_active, 'badge-muted' => ! $role->is_active])>
                                {{ $role->is_active ? 'active' : 'inactive' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endsection
