@props(['label', 'value', 'hint' => null, 'tone' => 'brand'])

@php
    $toneClass = match ($tone) {
        'success' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
        'danger' => 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300',
        'gold' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
        default => 'bg-brand-50 text-brand-700 dark:bg-brand-400/10 dark:text-brand-200',
    };
@endphp

<div class="card p-5">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $label }}</p>
            <p class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $value }}</p>
        </div>
        <span class="grid h-10 w-10 place-items-center rounded-xl {{ $toneClass }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h12A2.25 2.25 0 0 1 20.25 6v12A2.25 2.25 0 0 1 18 20.25H6A2.25 2.25 0 0 1 3.75 18V6Zm0 3h16.5"/></svg>
        </span>
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>
    @endif
</div>
