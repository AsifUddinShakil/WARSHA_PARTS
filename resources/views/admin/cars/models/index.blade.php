@extends('admin.layouts.app')

@section('title', 'Car models')
@section('subtitle', 'Car models (per make)')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Car models</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $models->total() }} models</p>
            </div>
            <a href="{{ route('panel.car-models.create') }}" class="btn btn-primary btn-sm">New model</a>
        </div>
        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.car-models.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[12rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Name (EN/AR) or alternative name">
                </div>
                <div class="w-56">
                    <label class="label" for="make_id">Make</label>
                    <select id="make_id" name="make_id" class="input">
                        <option value="">All makes</option>
                        @foreach ($makes as $make)
                            <option value="{{ $make->make_id }}" @selected(($filters['make_id'] ?? '') === $make->make_id)>{{ $make->name_en }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-40">
                    <label class="label" for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                    </select>
                </div>
                <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
                <a class="btn btn-ghost btn-sm" href="{{ route('panel.car-models.index') }}">Reset</a>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Make</th><th>Name (EN)</th><th>Name (AR)</th><th>Class</th><th>Taqdeer discount</th><th>Effective</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($models as $model)
                        @php
                            $modelDiscount = $model->taqdeer_discount;
                            $makeDiscount = $model->make?->valuationSetting?->taqdeer_discount;
                            $effectiveDiscount = $modelDiscount ?? $makeDiscount;
                        @endphp
                        <tr>
                            <td>@if ($model->make?->name_en){{ $model->make->name_en }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                            <td class="font-medium text-slate-900 dark:text-white">{{ $model->name_en }}</td>
                            <td dir="rtl">@if ($model->name_ar){{ $model->name_ar }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                            <td>@if ($model->class){{ $model->class }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                            <td class="text-xs">
                                @if ($modelDiscount !== null)
                                    <span class="font-semibold text-slate-800 dark:text-slate-100">{{ rtrim(rtrim(number_format((float) $modelDiscount * 100, 2), '0'), '.') }}%</span>
                                    <span class="ml-1 font-mono text-slate-400">({{ number_format((float) $modelDiscount, 2) }})</span>
                                @else
                                    <span class="text-slate-400">inherit</span>
                                    @if ($makeDiscount !== null)
                                        <span class="ml-1 font-mono text-slate-400">({{ rtrim(rtrim(number_format((float) $makeDiscount * 100, 2), '0'), '.') }}%)</span>
                                    @endif
                                @endif
                            </td>
                            <td class="text-xs">
                                @if ($effectiveDiscount !== null)
                                    <span class="font-semibold text-slate-800 dark:text-slate-100">{{ rtrim(rtrim(number_format((float) $effectiveDiscount * 100, 2), '0'), '.') }}%</span>
                                    <span class="ml-1 font-mono text-slate-400">({{ number_format((float) $effectiveDiscount, 2) }})</span>
                                    @if ($modelDiscount === null)
                                        <span class="ml-1 text-[11px] text-slate-400">from make</span>
                                    @endif
                                @else
                                    <span class="text-blue-500 dark:text-blue-400">null</span>
                                @endif
                            </td>
                            <td><span @class(['badge', 'badge-success' => $model->is_active, 'badge-muted' => ! $model->is_active])>{{ $model->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('panel.car-models.edit', $model) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('panel.car-models.destroy', $model) }}" onsubmit="return confirm('Delete this model?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-sm text-slate-500">No car models found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $models->links() }}</div>
    </div>
@endsection
