@extends('admin.layouts.app')

@section('title', $title)
@section('subtitle', 'Manage part attribute values used by part cards')

@section('content')
    <div class="space-y-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $title }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Add, edit, or delete {{ strtolower($title) }}.</p>
                </div>
                <a href="{{ route('panel.taxonomies.create', $type) }}" class="btn btn-primary btn-sm">New entry</a>
            </div>

            <form method="GET" class="grid gap-3 border-b border-slate-200 p-4 dark:border-slate-800 sm:grid-cols-[1fr,11rem,auto,auto] sm:items-end">
                <div>
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Key or name">
                </div>
                <div>
                    <label class="label" for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('panel.taxonomies.index', $type) }}" class="btn btn-ghost">Reset</a>
            </form>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ $keyName }}</th>
                            <th>Name (EN)</th>
                            <th>Name (AR)</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="mono font-semibold">{{ $row->getKey() }}</td>
                                <td>{{ $row->name_en ?: '—' }}</td>
                                <td>{{ $row->name_ar ?: '—' }}</td>
                                <td>
                                    <span @class(['badge', 'badge-success' => $row->is_active, 'badge-muted' => ! $row->is_active])>
                                        {{ $row->is_active ? 'active' : 'inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('panel.taxonomies.edit', [$type, $row->getKey()]) }}" class="btn btn-ghost btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('panel.taxonomies.destroy', [$type, $row->getKey()]) }}" onsubmit="return confirm('Delete this entry?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-sm text-danger-600">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No entries found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($rows->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $rows->links() }}</div>
            @endif
        </div>
    </div>
@endsection
