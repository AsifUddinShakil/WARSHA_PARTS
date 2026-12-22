@extends('admin.layouts.app')

@section('title', 'Services')
@section('subtitle', 'API service catalog')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Services</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $services->total() }} entries · subscriptions attach to these keys</p>
            </div>
            <a href="{{ route('panel.services.create') }}" class="btn btn-primary btn-sm">New service</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.services.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Key, name or route">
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
                <a href="{{ route('panel.services.index') }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Service key</th>
                        <th>Name</th>
                        <th>Route</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($services as $service)
                        <tr>
                            <td><span class="mono font-semibold">{{ $service->service_key }}</span></td>
                            <td class="font-semibold text-slate-800 dark:text-slate-100">{{ $service->service_name }}</td>
                            <td class="mono">{{ $service->route_name ?: '—' }}</td>
                            <td>
                                @if ($service->method)
                                    <span class="badge badge-muted font-mono">{{ strtoupper($service->method) }}</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td>
                                <span @class(['badge', 'badge-success' => $service->is_active, 'badge-muted' => ! $service->is_active])>
                                    {{ $service->is_active ? 'active' : 'inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('panel.services.edit', $service->service_key) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('panel.services.destroy', $service->service_key) }}" onsubmit="return confirm('Delete this service? Subscriptions and dependencies will be removed.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No services found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($services->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $services->links() }}
            </div>
        @endif
    </div>
@endsection
