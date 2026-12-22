@extends('admin.layouts.app')

@section('title', 'API logs')
@section('subtitle', 'Access pipeline request audit')

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat label="Requests (24h)" :value="$summary['total_24h']" tone="brand" />
        <x-stat label="Denied (24h)" :value="$summary['denied_24h']" tone="danger" />
        <x-stat label="Server errors (24h)" :value="$summary['errors_24h']" tone="gold" />
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Request log</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $logs->total() }} entries · newest first</p>
            </div>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.logs.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label class="label" for="request_id">Request ID</label>
                    <input id="request_id" name="request_id" value="{{ $filters['request_id'] ?? '' }}" class="input font-mono" placeholder="partial id">
                </div>
                <div>
                    <label class="label" for="account">Account</label>
                    <input id="account" name="account" value="{{ $filters['account'] ?? '' }}" class="input" placeholder="user@example.com">
                </div>
                <div>
                    <label class="label" for="service_key">Service key</label>
                    <input id="service_key" name="service_key" value="{{ $filters['service_key'] ?? '' }}" class="input font-mono" placeholder="parts.list">
                </div>
                <div>
                    <label class="label" for="country_code">Country</label>
                    <input id="country_code" name="country_code" value="{{ $filters['country_code'] ?? '' }}" class="input" placeholder="SA">
                </div>
                <div>
                    <label class="label" for="status_code">Status code</label>
                    <input id="status_code" name="status_code" value="{{ $filters['status_code'] ?? '' }}" class="input" placeholder="403">
                </div>
                <div>
                    <label class="label" for="denied_by">Denied by</label>
                    <input id="denied_by" name="denied_by" value="{{ $filters['denied_by'] ?? '' }}" class="input" placeholder="subscription, country…">
                </div>
                <div>
                    <label class="label" for="from">From</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="input">
                </div>
                <div>
                    <label class="label" for="to">To</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="input">
                </div>
                <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-4">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a href="{{ route('panel.logs.index') }}" class="btn btn-ghost">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Request</th>
                        <th>Account</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th>Duration</th>
                        <th class="text-end">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">
                                {{ $log->created_at ? \Illuminate\Support\Carbon::parse($log->created_at)->format('Y-m-d H:i:s') : '—' }}
                            </td>
                            <td>
                                <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $log->service_name ?: $log->service_key ?: '—' }}</div>
                                <div class="mono">{{ $log->method }} {{ $log->path }}</div>
                                <div class="mono text-slate-400">{{ $log->request_id }}</div>
                            </td>
                            <td class="text-xs">
                                <div>{{ $log->account ?: '—' }}</div>
                                @if ($log->ip)
                                    <div class="mono text-slate-400">{{ $log->ip }}</div>
                                @endif
                            </td>
                            <td><span class="badge badge-muted font-mono">{{ $log->country_code ?: '??' }}</span></td>
                            <td>
                                <span @class(['badge', 'badge-success' => $log->status_code < 400, 'badge-danger' => $log->status_code >= 400])>{{ $log->status_code }}</span>
                                @if ($log->denied_by)
                                    <div class="mt-1 text-[11px] font-semibold text-danger-600 dark:text-red-300">{{ $log->denied_by }}</div>
                                @endif
                            </td>
                            <td class="text-xs text-slate-500 dark:text-slate-400">{{ $log->duration_ms !== null ? $log->duration_ms . ' ms' : '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('panel.logs.show', $log->id) }}" class="btn btn-ghost btn-sm">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No log entries match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
