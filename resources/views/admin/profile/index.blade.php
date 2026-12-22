@extends('admin.layouts.app')

@section('title', 'My account')
@section('subtitle', 'Profile and password')

@section('content')
    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Account</h2>
            </div>
            <dl class="divide-y divide-slate-100 text-sm dark:divide-slate-800">
                @foreach ([
                    'Email' => $user->email,
                    'Name (EN)' => $user->name_en,
                    'Name (AR)' => $user->name_ar,
                    'Organization' => $user->org_id,
                    'Active' => $user->is_active ? 'Yes' : 'No',
                    'Last login' => $user->last_login_at?->format('Y-m-d H:i'),
                    'Roles' => implode(', ', $user->roleCodes()),
                ] as $label => $value)
                    <div class="flex items-start justify-between gap-4 px-5 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                        <dd class="text-end font-medium text-slate-700 dark:text-slate-200">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Change password</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Minimum 8 characters.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('panel.profile.password') }}" class="space-y-4 p-5">
                @csrf
                @method('PATCH')
                <div>
                    <label class="label" for="current_password">Current password</label>
                    <input id="current_password" name="current_password" type="password" class="input" required autocomplete="current-password">
                </div>
                <div>
                    <label class="label" for="password">New password</label>
                    <input id="password" name="password" type="password" class="input" required autocomplete="new-password">
                </div>
                <div>
                    <label class="label" for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="input" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary">Update password</button>
            </form>
        </div>
    </div>
@endsection
