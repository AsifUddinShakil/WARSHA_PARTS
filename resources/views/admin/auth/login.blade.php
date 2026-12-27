@php
    $panelLocale = app()->getLocale();
@endphp
<!DOCTYPE html>
<html lang="{{ $panelLocale }}" dir="{{ $panelLocale === 'ar' ? 'rtl' : 'ltr' }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · {{ config('panel.brand.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            var theme = localStorage.getItem('wp-theme');
            if (theme === 'dark' || (! theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-100 dark:bg-slate-950">
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
        <div class="pointer-events-none absolute inset-0">
            <div class="absolute -top-24 -start-24 h-80 w-80 rounded-full bg-brand-400/20 blur-3xl"></div>
            <div class="absolute -bottom-24 -end-24 h-80 w-80 rounded-full bg-gold-400/25 blur-3xl"></div>
        </div>

        <div class="relative w-full max-w-md">
            <div class="mb-6 text-center">
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-3xl bg-brand-600 text-2xl font-extrabold text-white shadow-lg">
                    {{ config('panel.brand.short') }}
                </div>
                <h1 class="mt-4 font-display text-2xl font-extrabold text-slate-900 dark:text-white">{{ config('panel.brand.name') }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ config('panel.brand.tagline') }}</p>
            </div>

            <div class="card p-6 sm:p-8">
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('panel.login.attempt') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="label" for="email">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" placeholder="admin@warshaplus.com" required autofocus autocomplete="username">
                    </div>
                    <div>
                        <label class="label" for="password">Password</label>
                        <input id="password" name="password" type="password" class="input" placeholder="••••••••" required autocomplete="current-password">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                        Remember me
                    </label>
                    <button type="submit" class="btn btn-primary w-full">Sign in</button>
                </form>

                <p class="mt-5 border-t border-slate-200 pt-4 text-center text-xs text-slate-400 dark:border-slate-800">
                    Access is limited to active <span class="font-semibold text-slate-500 dark:text-slate-300">super admin</span> and <span class="font-semibold text-slate-500 dark:text-slate-300">admin</span> accounts.
                </p>
            </div>

            <div class="mt-6 flex items-center justify-center gap-3 text-xs text-slate-400">
                <a href="{{ url('/') }}" class="hover:text-brand-600 dark:hover:text-brand-300">API status</a>
                <span>·</span>
                <a href="{{ url('/up') }}" class="hover:text-brand-600 dark:hover:text-brand-300">Health</a>
                <span>·</span>
                <div class="flex items-center gap-0.5 rounded-lg border border-slate-200 bg-white p-0.5 dark:border-slate-700 dark:bg-slate-900">
                    @foreach (['ar' => 'AR', 'en' => 'EN'] as $code => $label)
                        <form method="POST" action="{{ route('panel.language') }}">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $code }}">
                            <button type="submit" @class(['rounded-md px-2 py-1 text-xs font-bold transition', 'bg-brand-600 text-white' => ($panelLocale ?? 'en') === $code, 'text-slate-500 hover:text-slate-900 dark:text-slate-400' => ($panelLocale ?? 'en') !== $code])>{{ $label }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</body>
</html>
