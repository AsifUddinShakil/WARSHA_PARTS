@extends('admin.layouts.app')

@section('title', 'Response fields')
@section('subtitle', 'Role-based field visibility')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Services</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pick a service to configure its response fields and role visibility.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Route</th>
                        <th>Status</th>
                        <th class="text-end">Configure</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($services as $service)
                        <tr>
                            <td>
                                <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $service->service_name }}</div>
                                <div class="mono">{{ $service->service_key }}</div>
                            </td>
                            <td class="mono">{{ $service->route_name ?: '—' }}</td>
                            <td>
                                <span @class(['badge', 'badge-success' => $service->is_active, 'badge-muted' => ! $service->is_active])>
                                    {{ $service->is_active ? 'active' : 'inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('panel.response-fields.show', $service->service_key) }}" class="btn btn-ghost btn-sm">Manage fields</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No services yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
