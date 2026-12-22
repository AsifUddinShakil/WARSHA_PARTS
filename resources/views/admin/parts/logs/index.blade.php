@extends('admin.layouts.app')

@section('title', 'Activity log · '.$part->part_number)
@section('subtitle', 'Part action history')

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Activity log for {{ $part->part_number }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $part->name_en }}</p>
        </div>
        <a href="{{ route('panel.parts.index') }}" class="btn btn-ghost btn-sm">Back to parts</a>
    </div>

    <div class="card">
        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.parts.logs.index', $part) }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="action">Action</label>
                    <input id="action" name="action" value="{{ $filters['action'] ?? '' }}" class="input font-mono" placeholder="e.g. price.created">
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('panel.parts.logs.index', $part) }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr><th>Time</th><th>Action</th><th>Message</th><th>Actor</th><th>Details</th></tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-500 dark:text-slate-400">{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</td>
                            <td><span class="badge badge-muted font-mono">{{ $log->action }}</span></td>
                            <td class="text-sm text-slate-800 dark:text-slate-100">{{ $log->message ?: '—' }}</td>
                            <td class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $log->actor_email ?: 'system' }}</td>
                            <td class="max-w-md">
                                @if ($log->meta)
                                    <pre class="overflow-x-auto rounded bg-slate-50 p-2 text-[11px] text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ json_encode($log->meta, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) }}</pre>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">No activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
