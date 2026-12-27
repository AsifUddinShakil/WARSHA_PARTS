@extends('admin.layouts.app')

@section('title', 'Car makes')
@section('subtitle', 'Car makes and valuation settings')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Car makes</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $makes->total() }} makes</p>
            </div>
            <a href="{{ route('panel.car-makes.create') }}" class="btn btn-primary btn-sm">New make</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.car-makes.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Name (EN/AR) or alternative name">
                </div>
                <div class="w-44">
                    <label class="label" for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                    </select>
                </div>
                <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
                <a class="btn btn-ghost btn-sm" href="{{ route('panel.car-makes.index') }}">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name (EN)</th>
                        <th>Name (AR)</th>
                        <th>Taqdeer discount</th>
                        <th>Models</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($makes as $make)
                        @php $makeDiscount = $make->valuationSetting?->taqdeer_discount; @endphp
                        <tr>
                            <td class="font-medium text-slate-900 dark:text-white">{{ $make->name_en }}</td>
                            <td dir="rtl">@if ($make->name_ar){{ $make->name_ar }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                            <td class="text-xs">
                                @if ($makeDiscount !== null)
                                    <span class="font-semibold text-slate-800 dark:text-slate-100">{{ rtrim(rtrim(number_format((float) $makeDiscount * 100, 2), '0'), '.') }}%</span>
                                    <span class="ml-1 font-mono text-slate-400">({{ number_format((float) $makeDiscount, 2) }})</span>
                                @else
                                    <span class="text-blue-500 dark:text-blue-400">null</span>
                                @endif
                            </td>
                            <td>{{ $make->models_count }}</td>
                            <td>
                                <span @class(['badge', 'badge-success' => $make->is_active, 'badge-muted' => ! $make->is_active])>{{ $make->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="text-end">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('panel.car-makes.edit', $make) }}" class="btn btn-ghost btn-sm">Edit / valuation</a>
                                    <form method="POST" action="{{ route('panel.car-makes.destroy', $make) }}" onsubmit="return confirm('Delete this make?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-sm text-slate-500">No car makes found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $makes->links() }}</div>
    </div>
@endsection
