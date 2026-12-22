@extends('admin.layouts.app')

@section('title', 'Organization subscriptions')
@section('subtitle', 'Partner subscriptions, tokens and expiry')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Organization subscriptions</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $subscriptions->total() }} subscriptions · manage one organization at a time from its detail page</p>
            </div>
            <a href="{{ route('panel.organizations.index') }}" class="btn btn-primary btn-sm">Organizations</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.org-subscriptions.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label class="label" for="org_id">Organization ID</label>
                    <input id="org_id" name="org_id" value="{{ $filters['org_id'] ?? '' }}" class="input mono" placeholder="org id contains">
                </div>
                <div>
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="input">
                        <option value="">All</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a href="{{ route('panel.org-subscriptions.index') }}" class="btn btn-ghost">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Organization</th>
                        <th>Package</th>
                        <th>Services</th>
                        <th>Status</th>
                        <th>Expires</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subscriptions as $subscription)
                        <tr>
                            <td class="mono text-xs">{{ $subscription->id }}</td>
                            <td>
                                <a href="{{ route('panel.organizations.show', $subscription->org_id) }}" class="font-semibold text-brand-700 hover:underline dark:text-brand-300">
                                    {{ $subscription->org?->name ?? $subscription->org_id }}
                                </a>
                                <div class="mono max-w-[12rem] truncate text-xs text-slate-400">{{ $subscription->org_id }}</div>
                            </td>
                            <td class="text-sm">{{ $subscription->package?->name ?? '—' }}</td>
                            <td class="text-sm">{{ $subscription->services_count }}</td>
                            <td><span @class(['badge', 'badge-success' => $subscription->isUsable(), 'badge-warning' => $subscription->status === 'active' && ! $subscription->isUsable(), 'badge-muted' => ! in_array($subscription->status, ['active'], true)])>{{ $subscription->status }}</span></td>
                            <td class="text-xs">{{ optional($subscription->dt_expire)->format('Y-m-d') }}</td>
                            <td>
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('panel.organizations.show', $subscription->org_id) }}" class="btn btn-ghost btn-sm">Manage</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No organization subscriptions found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($subscriptions->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $subscriptions->links() }}
            </div>
        @endif
    </div>
@endsection
