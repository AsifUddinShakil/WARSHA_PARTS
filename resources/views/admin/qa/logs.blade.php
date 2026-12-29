@extends('admin.layouts.app')

@section('title', 'QA logs')
@section('subtitle', 'Recorded QA actions and ticket links')

@section('content')
    <div class="card">
        <div class="card-header">
            <div><h2 class="text-sm font-bold text-slate-900 dark:text-white">QA logs</h2><p class="text-xs text-slate-500 dark:text-slate-400">{{ $logs->total() }} entries</p></div>
            <a href="{{ route('panel.qa.index') }}" class="btn btn-ghost btn-sm">Back to QA</a>
        </div>
        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.qa.logs') }}" class="flex flex-wrap items-end gap-3">
                <div class="w-56">
                    <label class="label" for="method">Method</label>
                    <input id="method" name="method" value="{{ $filters['method'] ?? '' }}" class="input" placeholder="addTestCase">
                </div>
                <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
                <a class="btn btn-ghost btn-sm" href="{{ route('panel.qa.logs') }}">Reset</a>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Method</th><th>Account</th><th>Payload</th><th>Ticket URL</th><th>State</th><th>Created at</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="font-mono text-xs">{{ $log->method }}</td>
                            <td class="text-xs">{{ $log->account ?? 'system' }}</td>
                            <td class="font-mono text-[11px]">{{ json_encode($log->payload) }}</td>
                            <td class="text-xs">{{ $log->ticket_url ? \Illuminate\Support\Str::limit($log->ticket_url, 40) : '—' }}</td>
                            <td>@include('admin.partials.status-badge', ['active' => $log->state])</td>
                            <td class="text-xs">{{ optional($log->created_at)?->toDateTimeString() }}</td>
                        </tr>
                    @empty
                        @include('admin.partials.empty-row', ['colspan' => 6, 'message' => 'No QA logs found.'])
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $logs->links() }}</div>
    </div>
@endsection
