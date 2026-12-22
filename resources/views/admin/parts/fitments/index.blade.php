@extends('admin.layouts.app')

@section('title', 'Car fitments - '.$part->part_number)
@section('subtitle', 'Link part to make/model/variant')

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Car fitments for {{ $part->part_number }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $part->name_en }}. Link at make, model, or variant level (Option A). Each link is logged.</p>
        </div>
        <a href="{{ route('panel.parts.index') }}" class="btn btn-ghost btn-sm">Back to parts</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-1">
            <div class="card-header"><h3 class="text-sm font-bold text-slate-900 dark:text-white">Link fitment</h3></div>
            <form method="POST" action="{{ route('panel.parts.fitments.store', $part) }}" class="space-y-4 p-5" x-data="{ level: '{{ old('fitment_level', 'make') }}' }">
                @csrf
                <div>
                    <label class="label" for="fitment_level">Fitment level</label>
                    <select id="fitment_level" name="fitment_level" class="input" x-model="level">
                        <option value="make">Make</option>
                        <option value="model">Model</option>
                        <option value="variant">Variant</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="make_id">Make</label>
                    <select id="make_id" name="make_id" class="input">
                        <option value="">Select make...</option>
                        @foreach ($makes as $make)
                            <option value="{{ $make->make_id }}" @selected(old('make_id') === $make->make_id)>{{ $make->name_en }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="level === 'model' || level === 'variant'">
                    <label class="label" for="model_id">Model</label>
                    <select id="model_id" name="model_id" class="input">
                        <option value="">Select model...</option>
                        @foreach ($models as $model)
                            <option value="{{ $model->model_id }}" @selected(old('model_id') === $model->model_id)>{{ $model->make?->name_en }} - {{ $model->name_en }}{{ $model->class ? ' ('.$model->class.')' : '' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Model must belong to selected make.</p>
                </div>
                <div x-show="level === 'variant'">
                    <label class="label" for="car_variant_id">Variant</label>
                    <select id="car_variant_id" name="car_variant_id" class="input">
                        <option value="">Select variant...</option>
                        @foreach ($variants as $variant)
                            @php $vlabel = ($variant->carModel?->make?->name_en ? $variant->carModel->make->name_en.' - ' : '').($variant->carModel?->name_en ?: 'Model').($variant->year_from ? ' '.$variant->year_from.($variant->year_to ? '-'.$variant->year_to : '') : '').($variant->engine ? ' '.$variant->engine : '').($variant->trim ? ' '.$variant->trim : ''); @endphp
                            <option value="{{ $variant->car_id }}" @selected(old('car_variant_id') === $variant->car_id)>{{ $vlabel }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Variant must belong to selected model/make.</p>
                </div>
                <div>
                    <label class="label" for="notes">Notes (optional)</label>
                    <input id="notes" name="notes" value="{{ old('notes') }}" class="input" maxlength="255">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Link fitment</button>
            </form>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Linked fitments</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $fitments->count() }} linked.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Level</th><th>Target</th><th>Notes</th><th>Created by</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($fitments as $fitment)
                            @php
                                $target = match($fitment->fitment_level) {
                                    'make' => $fitment->make?->name_en ?: $fitment->make_id,
                                    'model' => ($fitment->carModel?->make?->name_en ? $fitment->carModel->make->name_en.' - ' : '').($fitment->carModel?->name_en ?: $fitment->model_id),
                                    'variant' => ($fitment->variant?->carModel?->make?->name_en ? $fitment->variant->carModel->make->name_en.' - ' : '').($fitment->variant?->carModel?->name_en ?: 'Variant').($fitment->variant?->year_from ? ' '.$fitment->variant->year_from.($fitment->variant->year_to ? '-'.$fitment->variant->year_to : '') : '').($fitment->variant?->engine ? ' '.$fitment->variant->engine : '').($fitment->variant?->trim ? ' '.$fitment->variant->trim : ''),
                                    default => $fitment->target_key,
                                };
                            @endphp
                            <tr>
                                <td><span class="badge badge-muted">{{ $fitment->fitment_level }}</span></td>
                                <td class="text-sm text-slate-800 dark:text-slate-100">{{ $target }}</td>
                                <td class="text-sm text-slate-600 dark:text-slate-300">{{ $fitment->notes ?: '-' }}</td>
                                <td class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $fitment->created_by ?: 'system' }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('panel.parts.fitments.destroy', [$part, $fitment]) }}" onsubmit="return confirm('Unlink this fitment?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Unlink</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-sm text-slate-500">No car fitments linked.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
