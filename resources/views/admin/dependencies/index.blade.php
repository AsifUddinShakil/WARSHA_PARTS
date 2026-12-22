@extends('admin.layouts.app')

@section('title', 'Service dependencies')
@section('subtitle', 'Inherited access between services')

@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-1">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Add dependency</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Subscribing to the parent grants the child.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('panel.dependencies.store') }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <label class="label" for="parent_service_key">Parent service</label>
                    <select id="parent_service_key" name="parent_service_key" class="input" required>
                        <option value="">Select service…</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->service_key }}" @selected(old('parent_service_key') === $service->service_key)>{{ $service->service_name }} ({{ $service->service_key }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="text-center text-slate-400">
                    <svg class="mx-auto h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5 12 21m0 0-7.5-7.5M12 21V3"/></svg>
                </div>
                <div>
                    <label class="label" for="child_service_key">Child service</label>
                    <select id="child_service_key" name="child_service_key" class="input" required>
                        <option value="">Select service…</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->service_key }}" @selected(old('child_service_key') === $service->service_key)>{{ $service->service_name }} ({{ $service->service_key }})</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                    Dependency is active
                </label>
                <button type="submit" class="btn btn-primary w-full">Save dependency</button>
            </form>
        </div>

        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Dependencies</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $dependencies->total() }} inheritance rules · cycles are rejected</p>
                </div>
            </div>

            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('panel.dependencies.index') }}" class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[12rem] flex-1">
                        <label class="label" for="parent">Parent</label>
                        <select id="parent" name="parent" class="input">
                            <option value="">All</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->service_key }}" @selected(($filters['parent'] ?? '') === $service->service_key)>{{ $service->service_key }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-[12rem] flex-1">
                        <label class="label" for="child">Child</label>
                        <select id="child" name="child" class="input">
                            <option value="">All</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->service_key }}" @selected(($filters['child'] ?? '') === $service->service_key)>{{ $service->service_key }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a href="{{ route('panel.dependencies.index') }}" class="btn btn-ghost">Reset</a>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Parent</th>
                            <th>Child</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dependencies as $dependency)
                            <tr>
                                <td><span class="mono font-semibold">{{ $dependency->parent_service_key }}</span></td>
                                <td><span class="mono">{{ $dependency->child_service_key }}</span></td>
                                <td>
                                    <span @class(['badge', 'badge-success' => $dependency->is_active, 'badge-muted' => ! $dependency->is_active])>
                                        {{ $dependency->is_active ? 'active' : 'inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        <form method="POST" action="{{ route('panel.dependencies.update', $dependency->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $dependency->is_active ? 0 : 1 }}">
                                            <button type="submit" @class(['btn btn-sm', 'btn-ghost' => $dependency->is_active, 'btn-gold' => ! $dependency->is_active])>
                                                {{ $dependency->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('panel.dependencies.destroy', $dependency->id) }}" onsubmit="return confirm('Delete this dependency?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No dependencies configured.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($dependencies->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $dependencies->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
