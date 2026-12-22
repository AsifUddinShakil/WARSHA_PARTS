@extends('admin.layouts.app')

@section('title', 'Log detail')
@section('subtitle', 'Request ' . $log->request_id)

@php
    $pretty = function ($value) {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
        }
        return is_array($value) ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : (string) $value;
    };
@endphp

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('panel.logs.index') }}" class="btn btn-ghost btn-sm">&larr; Back to logs</a>
        <span @class(['badge', 'badge-success' => $log->status_code < 400, 'badge-danger' => $log->status_code >= 400])>{{ $log->status_code }} {{ $log->denied_by ? '· ' . $log->denied_by : '' }}</span>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-1">
            <div class="card">
                <div class="card-header"><h2 class="text-sm font-bold text-slate-900 dark:text-white">Request</h2></div>
                <dl class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @foreach ([
                        'Request ID' => $log->request_id,
                        'Service' => $log->service_name,
                        'Service key' => $log->service_key,
                        'Route' => $log->route_name,
                        'Method / path' => trim(($log->method ?? '') . ' ' . ($log->path ?? '')),
                        'Account' => $log->account,
                        'Country' => $log->country_code,
                        'IP' => $log->ip,
                        'Status' => $log->status_code,
                        'Denied by' => $log->denied_by,
                        'Deny code' => $log->deny_code,
                        'Access type' => $log->subscription_access_type,
                        'Granted via' => $log->granted_via_service_key,
                        'Bypassed rules' => is_array($log->bypassed_rules) ? implode(', ', $log->bypassed_rules) : null,
                        'Override' => $log->override_id,
                        'Duration' => $log->duration_ms !== null ? $log->duration_ms . ' ms' : null,
                        'Request bytes' => $log->request_bytes,
                        'Response bytes' => $log->response_bytes,
                        'Created' => $log->created_at,
                    ] as $label => $value)
                        <div class="flex items-start justify-between gap-4 px-5 py-2.5">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="text-end font-medium text-slate-700 dark:text-slate-200">{{ $value !== null && $value !== '' ? $value : '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="text-sm font-bold text-slate-900 dark:text-white">Context</h2></div>
                <div class="space-y-2 p-5 text-xs text-slate-600 dark:text-slate-300">
                    <div><span class="font-semibold">Roles:</span> {{ is_array($log->roles) && $log->roles ? implode(', ', $log->roles) : '—' }}</div>
                    <div><span class="font-semibold">Role profile:</span> {{ $log->role_profile ?: '—' }}</div>
                    <div class="break-all"><span class="font-semibold">User agent:</span> {{ $log->user_agent ?: '—' }}</div>
                    @if ($log->error)
                        <div class="rounded-lg bg-red-50 p-3 text-red-700 dark:bg-red-500/10 dark:text-red-200">{{ $log->error }}</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-6 xl:col-span-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Payload</h2>
                    <span class="mono">{{ $log->request_bytes ? $log->request_bytes . ' bytes' : '' }}</span>
                </div>
                <pre class="max-h-[28rem] overflow-auto whitespace-pre-wrap break-all rounded-b-2xl bg-slate-950 p-5 text-xs leading-relaxed text-slate-200">{{ $pretty($log->payload) ?: '—' }}</pre>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Response</h2>
                    <span class="mono">{{ $log->response_bytes ? $log->response_bytes . ' bytes' : '' }}</span>
                </div>
                <pre class="max-h-[28rem] overflow-auto whitespace-pre-wrap break-all rounded-b-2xl bg-slate-950 p-5 text-xs leading-relaxed text-slate-200">{{ $pretty($log->response) ?: '—' }}</pre>
            </div>
        </div>
    </div>
@endsection
