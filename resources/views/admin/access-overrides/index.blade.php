@extends('admin.layouts.app')

@section('title', 'Access overrides')
@section('subtitle', 'Per-email bypass rules')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Access overrides</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $overrides->total() }} accounts with custom access rules</p>
            </div>
            <a href="{{ route('panel.access-overrides.create') }}" class="btn btn-primary btn-sm">New override</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.access-overrides.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search email</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="user@example.com">
                </div>
                <div class="w-44">
                    <label class="label" for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('panel.access-overrides.index') }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Rules</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($overrides as $override)
                        <tr>
                            <td class="font-semibold text-slate-800 dark:text-slate-100">{{ $override->email }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (['subscription' => 'Subscription', 'country' => 'Country', 'account_active' => 'Account active'] as $key => $label)
                                        @if (! empty(($override->rules ?? [])[$key]))
                                            <span class="badge badge-brand">{{ $label }}</span>
                                        @endif
                                    @endforeach
                                    @if (empty(array_filter((array) ($override->rules ?? []))))
                                        <span class="badge badge-muted">No bypass</span>
                                    @endif
                                </div>
                            </td>
                            <td class="max-w-xs truncate text-xs text-slate-500 dark:text-slate-400">{{ $override->reason ?: '—' }}</td>
                            <td>
                                <span @class(['badge', 'badge-success' => $override->is_active, 'badge-muted' => ! $override->is_active])>
                                    {{ $override->is_active ? 'active' : 'inactive' }}
                                </span>
                            </td>
                            <td class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $override->updated_at ? \Illuminate\Support\Carbon::parse($override->updated_at)->format('Y-m-d H:i') : '—' }}
                                @if ($override->updated_by)
                                    <div class="mono">{{ $override->updated_by }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('panel.access-overrides.edit', $override->id) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('panel.access-overrides.destroy', $override->id) }}" onsubmit="return confirm('Delete this override?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No overrides configured.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($overrides->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $overrides->links() }}
            </div>
        @endif
    </div>
@endsection
