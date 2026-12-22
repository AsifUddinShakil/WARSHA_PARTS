@extends('admin.layouts.app')

@section('title', 'Packages')
@section('subtitle', 'Organization packages and per-service quotas')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Packages</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $packages->total() }} packages · quota totals are copied to each organization subscription</p>
            </div>
            <a href="{{ route('panel.packages.create') }}" class="btn btn-primary btn-sm">New package</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.packages.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Package name">
                </div>
                <div>
                    <label class="label" for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a href="{{ route('panel.packages.index') }}" class="btn btn-ghost">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Package</th>
                        <th>Services</th>
                        <th>Subscriptions</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($packages as $package)
                        <tr>
                            <td>
                                <a href="{{ route('panel.packages.edit', $package->id) }}" class="font-semibold text-brand-700 hover:underline dark:text-brand-300">{{ $package->name }}</a>
                                <div class="max-w-xs truncate text-xs text-slate-400">{{ $package->description ?: '—' }}</div>
                            </td>
                            <td class="text-sm">{{ $package->services_count }}</td>
                            <td class="text-sm">{{ $package->subscriptions_count }}</td>
                            <td><span @class(['badge', 'badge-success' => $package->is_active, 'badge-muted' => ! $package->is_active])>{{ $package->is_active ? 'active' : 'inactive' }}</span></td>
                            <td class="text-xs text-slate-400">{{ optional($package->updated_at)->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('panel.packages.edit', $package->id) }}" class="btn btn-ghost btn-sm">Manage</a>
                                    <form method="POST" action="{{ route('panel.packages.destroy', $package->id) }}" onsubmit="return confirm('Delete this package and its service rows?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No packages found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($packages->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $packages->links() }}
            </div>
        @endif
    </div>
@endsection
