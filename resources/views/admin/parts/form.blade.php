@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New part' : 'Edit part')
@section('subtitle', 'Part master data')

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ $mode === 'create' ? route('panel.parts.store') : route('panel.parts.update', $part) }}" class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create part' : 'Update part' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">`part_number` is the business key. `card_id` is optional.</p>
                </div>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="part_number">Part number</label>
                    <input id="part_number" name="part_number" value="{{ old('part_number', $part->part_number) }}" class="input font-mono" @readonly($mode === 'edit') required>
                </div>
                <div>
                    <label class="label" for="card_id">Card</label>
                    <select id="card_id" name="card_id" class="input">
                        <option value="">No card</option>
                        @foreach ($cards as $card)
                            <option value="{{ $card->card_id }}" @selected(old('card_id', $part->card_id) === $card->card_id)>{{ $card->card_id }} ({{ $card->category_id }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="name_en">Name (EN)</label>
                    <input id="name_en" name="name_en" value="{{ old('name_en', $part->name_en) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="name_ar">Name (AR)</label>
                    <input id="name_ar" name="name_ar" value="{{ old('name_ar', $part->name_ar) }}" class="input" dir="rtl">
                </div>
                <div>
                    <label class="label" for="origin">Origin</label>
                    <input id="origin" name="origin" value="{{ old('origin', $part->origin) }}" class="input">
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 pb-2 text-sm text-slate-600 dark:text-slate-300">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $part->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                        Active
                    </label>
                </div>
                <div><label class="label" for="weight">Weight</label><input id="weight" name="weight" value="{{ old('weight', $part->weight) }}" class="input" type="number" step="0.001" min="0"></div>
                <div><label class="label" for="length">Length</label><input id="length" name="length" value="{{ old('length', $part->length) }}" class="input" type="number" step="0.001" min="0"></div>
                <div><label class="label" for="width">Width</label><input id="width" name="width" value="{{ old('width', $part->width) }}" class="input" type="number" step="0.001" min="0"></div>
                <div><label class="label" for="height">Height</label><input id="height" name="height" value="{{ old('height', $part->height) }}" class="input" type="number" step="0.001" min="0"></div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.parts.index') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create part' : 'Save changes' }}</button>
            </div>
        </form>
    </div>
@endsection
