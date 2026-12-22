@extends('admin.layouts.app')

@section('title', 'Countries')
@section('subtitle', 'Country access policy')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Country policies</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $countries->total() }} countries · toggle to allow or deny API access by country</p>
            </div>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.countries.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Code, English or Arabic name">
                </div>
                <div class="w-44">
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="input">
                        <option value="">All</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('panel.countries.index') }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name (EN)</th>
                        <th>Name (AR)</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($countries as $country)
                        <tr x-data="{ open: false }">
                            <td><span class="badge badge-brand font-mono">{{ $country->code }}</span></td>
                            <td class="font-semibold text-slate-800 dark:text-slate-100">{{ $country->name_en }}</td>
                            <td dir="rtl" class="text-slate-600 dark:text-slate-300">{{ $country->name_ar ?: '—' }}</td>
                            <td>
                                <span @class(['badge', 'badge-success' => $country->is_active, 'badge-muted' => ! $country->is_active])>
                                    {{ $country->is_active ? 'active' : 'inactive' }}
                                </span>
                            </td>
                            <td class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $country->updated_at ? \Illuminate\Support\Carbon::parse($country->updated_at)->format('Y-m-d H:i') : '—' }}
                                @if ($country->updated_by)
                                    <div class="mono">{{ $country->updated_by }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" class="btn btn-ghost btn-sm" @click="open = true">Edit</button>
                                    <form method="POST" action="{{ route('panel.countries.toggle', $country->code) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" @class(['btn btn-sm', 'btn-danger' => $country->is_active, 'btn-gold' => ! $country->is_active])>
                                            {{ $country->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                </div>

                                <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                    <div class="absolute inset-0 bg-slate-900/50" @click="open = false"></div>
                                    <div class="relative w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-700 dark:bg-slate-900" x-transition>
                                        <div class="mb-4 flex items-start justify-between gap-4">
                                            <div>
                                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit country</h3>
                                                <p class="mono">{{ $country->code }}</p>
                                            </div>
                                            <button type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" @click="open = false">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                        <form method="POST" action="{{ route('panel.countries.update', $country->code) }}" class="space-y-4">
                                            @csrf
                                            @method('PATCH')
                                            <div>
                                                <label class="label">Name (English)</label>
                                                <input name="name_en" value="{{ $country->name_en }}" class="input" required>
                                            </div>
                                            <div>
                                                <label class="label">Name (Arabic)</label>
                                                <input name="name_ar" value="{{ $country->name_ar }}" class="input" dir="rtl">
                                            </div>
                                            <input type="hidden" name="is_active" value="0">
                                            <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                                                <input type="checkbox" name="is_active" value="1" @checked($country->is_active) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                                                Active (API requests from this country are allowed)
                                            </label>
                                            <div class="flex justify-end gap-2 pt-2">
                                                <button type="button" class="btn btn-ghost" @click="open = false">Cancel</button>
                                                <button type="submit" class="btn btn-primary">Save changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No countries match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($countries->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $countries->links() }}
            </div>
        @endif
    </div>
@endsection
