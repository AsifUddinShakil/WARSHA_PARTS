@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New subscription' : 'Edit subscription')
@section('subtitle', 'Direct service subscription')

@section('content')
    <div class="max-w-2xl">
        <form method="POST"
              action="{{ $mode === 'create' ? route('panel.subscriptions.store') : route('panel.subscriptions.update', $subscription->id) }}"
              class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create subscription' : 'Update subscription' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">One direct row per account and service. Child services are inherited automatically.</p>
                </div>
            </div>

            <div class="space-y-4 p-5">
                <div>
                    <label class="label" for="account">Account email</label>
                    <input id="account" name="account" type="email" value="{{ old('account', $subscription->account) }}" class="input" placeholder="user@example.com" required>
                </div>
                <div>
                    <label class="label" for="service_key">Service</label>
                    <select id="service_key" name="service_key" class="input" required>
                        <option value="">Select service…</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->service_key }}" @selected(old('service_key', $subscription->service_key) === $service->service_key)>{{ $service->service_name }} ({{ $service->service_key }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="dt_start">Starts on</label>
                        <input id="dt_start" name="dt_start" type="date" value="{{ old('dt_start', optional($subscription->dt_start)->format('Y-m-d')) }}" class="input">
                    </div>
                    <div>
                        <label class="label" for="dt_expire">Expires on</label>
                        <input id="dt_expire" name="dt_expire" type="date" value="{{ old('dt_expire', optional($subscription->dt_expire)->format('Y-m-d')) }}" class="input" required>
                    </div>
                </div>
                <div>
                    <label class="label" for="note">Note</label>
                    <textarea id="note" name="note" rows="3" class="input" placeholder="Optional note">{{ old('note', $subscription->note) }}</textarea>
                </div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $subscription->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                    Subscription is active
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.subscriptions.index') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create subscription' : 'Save changes' }}</button>
            </div>
        </form>
    </div>
@endsection
