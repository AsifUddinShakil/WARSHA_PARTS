@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New access override' : 'Edit access override')
@section('subtitle', 'Per-email bypass rules')

@section('content')
    <div class="max-w-3xl">
        <form method="POST"
              action="{{ $mode === 'create' ? route('panel.access-overrides.store') : route('panel.access-overrides.update', $override->id) }}"
              class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create override' : 'Update override' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Rules override the standard checks for one account.</p>
                </div>
            </div>

            <div class="space-y-5 p-5">
                <div>
                    <label class="label" for="email">Account email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $override->email) }}" class="input" placeholder="user@example.com" required>
                </div>

                <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                    <p class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Bypass rules</p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @php
                            $rules = old('rules', (array) ($override->rules ?? []));
                            $ruleOptions = [
                                'subscription' => ['Subscription check', 'Allow access without an active subscription'],
                                'country' => ['Country check', 'Allow access from blocked countries'],
                                'account_active' => ['Account active check', 'Allow access for inactive accounts'],
                            ];
                        @endphp
                        @foreach ($ruleOptions as $key => [$label, $hint])
                            <label class="cursor-pointer rounded-xl border border-slate-200 p-3 text-sm hover:border-brand-300 dark:border-slate-700">
                                <span class="flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-100">
                                    <input type="checkbox" name="rules[{{ $key }}]" value="1" @checked(! empty($rules[$key])) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                                    {{ $label }}
                                </span>
                                <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="label" for="reason">Reason</label>
                    <textarea id="reason" name="reason" rows="3" class="input" placeholder="Why is this override needed?">{{ old('reason', $override->reason) }}</textarea>
                </div>

                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $override->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                    Override is active
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.access-overrides.index') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create override' : 'Save changes' }}</button>
            </div>
        </form>
    </div>
@endsection
