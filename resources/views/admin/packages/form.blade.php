@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New package' : 'Edit package')
@section('subtitle', 'Organization packages and per-service quotas')

@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-1">
            <form method="POST"
                  action="{{ $mode === 'create' ? route('panel.packages.store') : route('panel.packages.update', $package->id) }}"
                  class="card">
                @csrf
                @if ($mode === 'edit')
                    @method('PATCH')
                @endif

                <div class="card-header">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create package' : 'Package details' }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Packages define which services an organization can call and how many requests each service allows.</p>
                    </div>
                </div>

                <div class="space-y-4 p-5">
                    <div>
                        <label class="label" for="name">Name</label>
                        <input id="name" name="name" value="{{ old('name', $package->name) }}" class="input" required>
                    </div>
                    <div>
                        <label class="label" for="description">Description</label>
                        <input id="description" name="description" value="{{ old('description', $package->description) }}" class="input">
                    </div>
                    <input type="hidden" name="is_active" value="0">
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                        Package is active
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                    <a href="{{ route('panel.packages.index') }}" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create package' : 'Save changes' }}</button>
                </div>
            </form>
        </div>

        <div class="xl:col-span-2">
            @if ($mode === 'create')
                <div class="card">
                    <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        Save the package first, then configure services and quotas here.
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('panel.packages.services.update', $package->id) }}" class="card">
                    @csrf
                    @method('PUT')
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Services and quotas</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Toggle a service on, set its total quota and whether calls count against it. Empty total = unlimited.</p>
                        </div>
                        <button class="btn btn-primary btn-sm" type="submit">Save quotas</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th class="w-32">Quota total</th>
                                    <th class="w-24">Counts</th>
                                    <th class="w-24">Enabled</th>
                                    <th class="w-24">Fields</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($serviceRows as $row)
                                    @php $key = $row['service_key']; @endphp
                                    <tr>
                                        <td>
                                            <div class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $row['service_name'] }}</div>
                                            <div class="mono text-xs text-slate-400">{{ $key }}</div>
                                        </td>
                                        <td>
                                            <input type="number" min="0" name="services[{{ $key }}][quota_total]" value="{{ $row['quota_total'] }}" class="input" placeholder="∞">
                                        </td>
                                        <td>
                                            <input type="hidden" name="services[{{ $key }}][counts_against_quota]" value="0">
                                            <input type="checkbox" name="services[{{ $key }}][counts_against_quota]" value="1" @checked($row['counts_against_quota']) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                        </td>
                                        <td>
                                            <input type="hidden" name="services[{{ $key }}][is_active]" value="0">
                                            <input type="checkbox" name="services[{{ $key }}][is_active]" value="1" @checked($row['is_active']) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                        </td>
                                        <td>
                                            <a href="{{ route('panel.packages.fields', ['package' => $package->id, 'serviceKey' => $key]) }}" class="btn btn-ghost btn-sm">Fields</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">No services in the catalog yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
