@extends('admin.layouts.app')

@section('title', 'Car variants')
@section('subtitle', 'Car variants (fitment targets)')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Car variants</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $variants->total() }} variants (year/engine/class). These are the fitment targets.</p>
            </div>
            <a href="{{ route('panel.car-variants.create') }}" class="btn btn-primary btn-sm">New variant</a>
        </div>
        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.car-variants.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[12rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Model, engine, class">
                </div>
                <div class="min-w-[14rem]">
                    <label class="label" for="model_id">Model</label>
                    <select id="model_id" name="model_id" class="input">
                        <option value="">All models</option>
                        @foreach ($models as $m)
                            <option value="{{ $m->model_id }}" @selected(($filters['model_id'] ?? '') === $m->model_id)>{{ $m->make?->name_en }} - {{ $m->name_en }}</option>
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
                <a class="btn btn-ghost btn-sm" href="{{ route('panel.car-variants.index') }}">Reset</a>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Make / Model</th><th>Years</th><th>Engine</th><th>Class</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($variants as $variant)
                        <tr>
                            <td class="font-medium text-slate-900 dark:text-white">{{ $variant->carModel?->make?->name_en }} - {{ $variant->carModel?->name_en }}</td>
                            <td>@if ($variant->year_from){{ $variant->year_from }}{{ $variant->year_to ? '-'.$variant->year_to : '' }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                            <td>@if ($variant->engine){{ $variant->engine }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                            <td>@if ($variant->trim){{ $variant->trim }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                            <td><span @class(['badge', 'badge-success' => $variant->is_active, 'badge-muted' => ! $variant->is_active])>{{ $variant->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('panel.car-variants.edit', $variant) }}" class="btn btn-ghost btn-sm">Edit / prices</a>
                                    <form method="POST" action="{{ route('panel.car-variants.destroy', $variant) }}" onsubmit="return confirm('Delete this variant?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-sm text-slate-500">No car variants found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $variants->links() }}</div>
    </div>
@endsection
