@extends('admin.layouts.app')

@section('title', 'Parts log')
@section('subtitle', 'All part activity')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Parts log</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Every recorded action on parts, prices, photos, cards, and alternatives.</p>
            </div>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.part-logs.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Part, action, message, actor">
                </div>
                <div class="w-56">
                    <label class="label" for="action">Action</label>
                    <input id="action" name="action" value="{{ $filters['action'] ?? '' }}" class="input font-mono" placeholder="e.g. price.created">
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('panel.part-logs.index') }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr><th>Time</th><th>Part</th><th>Action</th><th>Message</th><th>Actor</th><th>Details</th></tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-500 dark:text-slate-400">{{ optional($log->created_at)->format('Y-m-d H:i:s') }}</td>
                            <td>
                                @if ($log->part)
                                    <a href="{{ route('panel.parts.logs.index', $log->part) }}" class="mono text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">{{ $log->part_number }}</a>
                                @else
                                    <span class="mono text-xs text-slate-400">{{ $log->part_number }}</span>
                                @endif
                            </td>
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
                        <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">No part activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
