@extends('admin.layouts.app')

@section('title', 'Subscriptions')
@section('subtitle', 'Direct service subscriptions')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Subscriptions</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $subscriptions->total() }} direct grants · inherited services are resolved from dependencies</p>
            </div>
            <a href="{{ route('panel.subscriptions.create') }}" class="btn btn-primary btn-sm">New subscription</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.subscriptions.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div>
                    <label class="label" for="account">Account</label>
                    <input id="account" name="account" value="{{ $filters['account'] ?? '' }}" class="input" placeholder="user@example.com">
                </div>
                <div>
                    <label class="label" for="service_key">Service</label>
                    <select id="service_key" name="service_key" class="input">
                        <option value="">All</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->service_key }}" @selected(($filters['service_key'] ?? '') === $service->service_key)>{{ $service->service_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="expired">Expiry</label>
                    <select id="expired" name="expired" class="input">
                        <option value="">All</option>
                        <option value="0" @selected(($filters['expired'] ?? '') === '0')>Not expired</option>
                        <option value="1" @selected(($filters['expired'] ?? '') === '1')>Expired</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a href="{{ route('panel.subscriptions.index') }}" class="btn btn-ghost">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Service</th>
                        <th>Start</th>
                        <th>Expires</th>
                        <th>Status</th>
                        <th>Note</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subscriptions as $subscription)
                        @php
                            $expiry = $subscription->dt_expire;
                            $isExpired = $expiry && $expiry->toDateString() < now()->toDateString();
                            $expiringSoon = $expiry && ! $isExpired && $expiry->toDateString() <= now()->addDays(30)->toDateString();
                        @endphp
                        <tr>
                            <td class="font-semibold text-slate-800 dark:text-slate-100">{{ $subscription->account }}</td>
                            <td><span class="mono">{{ $subscription->service_key }}</span></td>
                            <td class="text-xs text-slate-500 dark:text-slate-400">{{ optional($subscription->dt_start)->format('Y-m-d') ?? '—' }}</td>
                            <td class="text-xs {{ $isExpired ? 'font-semibold text-danger-600 dark:text-red-300' : 'text-slate-500 dark:text-slate-400' }}">
                                {{ optional($expiry)->format('Y-m-d') ?? '—' }}
                            </td>
                            <td>
                                @if ($isExpired)
                                    <span class="badge badge-danger">expired</span>
                                @elseif ($expiringSoon)
                                    <span class="badge badge-warning">expiring</span>
                                @else
                                    <span @class(['badge', 'badge-success' => $subscription->is_active, 'badge-muted' => ! $subscription->is_active])>
                                        {{ $subscription->is_active ? 'active' : 'inactive' }}
                                    </span>
                                @endif
                            </td>
                            <td class="max-w-xs truncate text-xs text-slate-500 dark:text-slate-400">{{ $subscription->note ?: '—' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('panel.subscriptions.edit', $subscription->id) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('panel.subscriptions.destroy', $subscription->id) }}" onsubmit="return confirm('Delete this subscription?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No subscriptions found.</td>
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
