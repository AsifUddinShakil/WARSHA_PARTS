@extends('admin.layouts.app')

@section('title', 'Monitoring')
@section('subtitle', 'Checks, snapshots, risks, issues, and counters')

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Open alerts</div>
                <div class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ $overview['open_count'] }}</div>
            </div>
            <div class="card p-5">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Registered checks</div>
                <div class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ count($overview['checks']) }}</div>
            </div>
            <div class="card p-5">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Counters</div>
                <div class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ count($overview['counters']) }}</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Checks</h2><p class="text-xs text-slate-500 dark:text-slate-400">Run a check to persist a snapshot and sample.</p></div></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Check</th><th>Domain</th><th>Last total</th><th>Last checked at</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($overview['checks'] as $check)
                            <tr>
                                <td class="font-medium text-slate-900 dark:text-white">{{ $check['label_en'] }} <span class="font-mono text-[11px] text-slate-400">{{ $check['code'] }}</span></td>
                                <td class="text-xs">{{ $check['domain'] }}</td>
                                <td class="text-xs">{{ $check['total'] ?? '—' }}</td>
                                <td class="text-xs">{{ $check['last_checked_at'] ?? '—' }}</td>
                                <td class="text-end">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('panel.monitoring.index', ['check' => $check['code']]) }}" class="btn btn-ghost btn-sm">Sample</a>
                                        <form method="POST" action="{{ route('panel.monitoring.checks.run', $check['code']) }}">
                                            @csrf
                                            <button class="btn btn-primary btn-sm" type="submit">Run</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            @include('admin.partials.empty-row', ['colspan' => 5, 'message' => 'No checks registered.'])
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($sample)
            <div class="card">
                <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Sample: {{ $sample['label_en'] }}</h2><p class="text-xs text-slate-500 dark:text-slate-400">{{ $sample['total'] }} matching records (limited to {{ count($sample['sample']) }})</p></div></div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Record</th></tr></thead>
                        <tbody>
                            @forelse ($sample['sample'] as $row)
                                <tr><td class="font-mono text-xs">{{ json_encode($row) }}</td></tr>
                            @empty
                                @include('admin.partials.empty-row', ['colspan' => 1, 'message' => 'No matching records.'])
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card">
                <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Risks</h2><p class="text-xs text-slate-500 dark:text-slate-400">{{ count($overview['risks']) }} entries</p></div></div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Service</th><th>Priority</th><th>Status</th><th>Logged</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($overview['risks'] as $alert)
                                <tr>
                                    <td class="text-xs">{{ $alert['service'] }}</td>
                                    <td>@include('admin.partials.priority-badge', ['priority' => $alert['priority']])</td>
                                    <td class="text-xs">{{ $alert['status'] }}</td>
                                    <td class="text-xs">{{ $alert['dt_logged'] }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('panel.monitoring.alerts.resolve', $alert['alert_id']) }}">
                                            @csrf
                                            <input type="hidden" name="is_resolved" value="{{ $alert['status'] === 'open' ? '1' : '0' }}">
                                            <button class="btn btn-ghost btn-sm" type="submit">{{ $alert['status'] === 'open' ? 'Resolve' : 'Reopen' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                @include('admin.partials.empty-row', ['colspan' => 5, 'message' => 'No risks logged.'])
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Issues</h2><p class="text-xs text-slate-500 dark:text-slate-400">{{ count($overview['issues']) }} entries</p></div></div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Service</th><th>Priority</th><th>Status</th><th>Logged</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($overview['issues'] as $alert)
                                <tr>
                                    <td class="text-xs">{{ $alert['service'] }}</td>
                                    <td>@include('admin.partials.priority-badge', ['priority' => $alert['priority']])</td>
                                    <td class="text-xs">{{ $alert['status'] }}</td>
                                    <td class="text-xs">{{ $alert['dt_logged'] }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('panel.monitoring.alerts.resolve', $alert['alert_id']) }}">
                                            @csrf
                                            <input type="hidden" name="is_resolved" value="{{ $alert['status'] === 'open' ? '1' : '0' }}">
                                            <button class="btn btn-ghost btn-sm" type="submit">{{ $alert['status'] === 'open' ? 'Resolve' : 'Reopen' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                @include('admin.partials.empty-row', ['colspan' => 5, 'message' => 'No issues logged.'])
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card">
                <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Log an alert</h2></div></div>
                <form method="POST" action="{{ route('panel.monitoring.alerts.store') }}" class="grid gap-3 p-5 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label class="label" for="service">Service</label>
                        <input id="service" name="service" class="input" required>
                    </div>
                    <div>
                        <label class="label" for="type">Type</label>
                        <select id="type" name="type" class="input">
                            <option value="risk">Risk</option>
                            <option value="issue">Issue</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="priority">Priority</label>
                        <select id="priority" name="priority" class="input">
                            @foreach (['L', 'M', 'H', 'C'] as $priority)
                                <option value="{{ $priority }}" @selected($priority === 'M')>{{ $priority }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end"><button class="btn btn-primary btn-sm" type="submit">Create alert</button></div>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Counters</h2></div></div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Key</th><th>Value</th><th>Updated at</th></tr></thead>
                        <tbody>
                            @forelse ($overview['counters'] as $counter)
                                <tr>
                                    <td class="font-mono text-xs">{{ $counter['counter_key'] }}</td>
                                    <td class="text-xs">{{ $counter['value'] }}</td>
                                    <td class="text-xs">{{ $counter['updated_at'] ?? '—' }}</td>
                                </tr>
                            @empty
                                @include('admin.partials.empty-row', ['colspan' => 3, 'message' => 'No counters tracked.'])
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div><h2 class="text-sm font-bold text-slate-900 dark:text-white">Recent check snapshots</h2></div></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Check</th><th>Total</th><th>Checked by</th><th>Checked at</th></tr></thead>
                    <tbody>
                        @forelse ($snapshots as $snapshot)
                            <tr>
                                <td class="font-mono text-xs">{{ $snapshot->check_code }}</td>
                                <td class="text-xs">{{ $snapshot->total }}</td>
                                <td class="text-xs">{{ $snapshot->checked_by ?? 'system' }}</td>
                                <td class="text-xs">{{ optional($snapshot->checked_at)?->toDateTimeString() }}</td>
                            </tr>
                        @empty
                            @include('admin.partials.empty-row', ['colspan' => 4, 'message' => 'No snapshots yet.'])
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
