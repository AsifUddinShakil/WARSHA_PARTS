@extends('admin.layouts.app')

@section('title', ($mode === 'create' ? 'New price' : 'Edit price') . ' · ' . $part->part_number)
@section('subtitle', 'Part price')

@section('content')
    <div class="max-w-2xl">
        <form method="POST" action="{{ $mode === 'create' ? route('panel.parts.prices.store', $part) : route('panel.parts.prices.update', [$part, $price]) }}" class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create price' : 'Update price' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $part->part_number }} · {{ $part->name_en }}</p>
                </div>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                <div>
                    <label class="label" for="price_amount">Price amount</label>
                    <input id="price_amount" name="price_amount" value="{{ old('price_amount', $price->price_amount) }}" class="input" type="number" step="0.01" min="0" required>
                </div>
                <div>
                    <label class="label" for="currency_code">Currency</label>
                    <input id="currency_code" name="currency_code" value="{{ old('currency_code', $price->currency_code ?? 'SAR') }}" class="input font-mono" maxlength="3" required>
                </div>
                <div>
                    <label class="label" for="effective_date">Effective date</label>
                    <input id="effective_date" name="effective_date" value="{{ old('effective_date', optional($price->effective_date)->toDateString()) }}" class="input" type="date" required>
                </div>
                <div>
                    <label class="label" for="source">Source</label>
                    <input id="source" name="source" value="{{ old('source', $price->source) }}" class="input" maxlength="50" placeholder="manual / supplier / import">
                    <p class="mt-1 text-xs text-slate-400">Optional free text. No fixed list.</p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.parts.prices.index', $part) }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create price' : 'Save changes' }}</button>
            </div>
        </form>
    </div>
@endsection
