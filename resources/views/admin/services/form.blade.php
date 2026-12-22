@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New service' : 'Edit service')
@section('subtitle', 'API service catalog')

@section('content')
    <div class="max-w-2xl">
        <form method="POST"
              action="{{ $mode === 'create' ? route('panel.services.store') : route('panel.services.update', $service->service_key) }}"
              class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create service' : 'Update service' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Service keys are referenced by subscriptions and dependencies.</p>
                </div>
            </div>

            <div class="space-y-4 p-5">
                <div>
                    <label class="label" for="service_key">Service key</label>
                    <input id="service_key" name="service_key" value="{{ old('service_key', $service->service_key) }}" class="input font-mono" placeholder="parts.list" @readonly($mode === 'edit') required>
                    @if ($mode === 'edit')
                        <p class="mt-1 text-xs text-slate-400">The key cannot be changed after creation.</p>
                    @endif
                </div>
                <div>
                    <label class="label" for="service_name">Display name</label>
                    <input id="service_name" name="service_name" value="{{ old('service_name', $service->service_name) }}" class="input" placeholder="List Parts" required>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="route_name">Route name</label>
                        <input id="route_name" name="route_name" value="{{ old('route_name', $service->route_name) }}" class="input font-mono" placeholder="parts.index">
                    </div>
                    <div>
                        <label class="label" for="method">HTTP method</label>
                        <select id="method" name="method" class="input">
                            <option value="">—</option>
                            @foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $method)
                                <option value="{{ $method }}" @selected(old('method', $service->method) === $method)>{{ $method }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                    Service is active
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.services.index') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create service' : 'Save changes' }}</button>
            </div>
        </form>
    </div>
@endsection
