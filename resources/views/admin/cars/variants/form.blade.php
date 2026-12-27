@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New car variant' : 'Edit car variant')
@section('subtitle', 'Car variant and market prices')

@section('content')
    <div class="max-w-5xl space-y-6">
        <form method="POST" action="{{ $mode === 'create' ? route('panel.car-variants.store') : route('panel.car-variants.update', $variant) }}" class="card">
            @csrf
            @if ($mode === 'edit') @method('PATCH') @endif
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create car variant' : 'Update car variant' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Variant is a fitment target (model + year/engine/class).</p>
                </div>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                @if ($mode === 'edit')
                    <div class="sm:col-span-2">
                        <label class="label">Variant (car) ID</label>
                        <input value="{{ $variant->car_id }}" class="input font-mono" readonly>
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <label class="label" for="model_id">Model</label>
                    <select id="model_id" name="model_id" class="input" @disabled($mode === 'edit') required>
                        <option value="">Select model?</option>
                        @foreach ($models as $m)
                            <option value="{{ $m->model_id }}" @selected(old('model_id', $variant->model_id) === $m->model_id)>{{ $m->make?->name_en }} - {{ $m->name_en }}{{ $m->class ? ' ('.$m->class.')' : '' }}</option>
                        @endforeach
                    </select>
                    @if ($mode === 'edit')<p class="mt-1 text-xs text-slate-500">Model is locked after creation (fitment integrity).</p>@endif
                </div>
                <div>
                    <label class="label" for="year_from">Year from</label>
                    <input id="year_from" name="year_from" type="number" min="1900" max="2100" value="{{ old('year_from', $variant->year_from) }}" class="input">
                </div>
                <div>
                    <label class="label" for="year_to">Year to</label>
                    <input id="year_to" name="year_to" type="number" min="1900" max="2100" value="{{ old('year_to', $variant->year_to) }}" class="input">
                </div>
                <div>
                    <label class="label" for="engine">Engine</label>
                    <input id="engine" name="engine" value="{{ old('engine', $variant->engine) }}" class="input" placeholder="e.g. 2.5L">
                </div>
                <div>
                    <label class="label" for="trim">Class</label>
                    <input id="trim" name="trim" value="{{ old('trim', $variant->trim) }}" class="input">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200 sm:col-span-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-brand-600" @checked(old('is_active', $variant->is_active))>
                    Active
                </label>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.car-variants.index') }}" class="btn btn-ghost btn-sm">Back</a>
                <button type="submit" class="btn btn-primary btn-sm">{{ $mode === 'create' ? 'Create variant' : 'Save changes' }}</button>
            </div>
        </form>

        @if ($mode === 'edit')
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="card">
                    <div class="card-header"><div><h3 class="text-sm font-bold text-slate-900 dark:text-white">Market prices</h3><p class="text-xs text-slate-500 dark:text-slate-400">Base prices used by the car price quote (legacy getCarPrices parity).</p></div></div>
                    <div class="p-5 space-y-4">
                        <form method="POST" action="{{ route('panel.car-variants.market-prices.store', $variant) }}" class="grid gap-3 sm:grid-cols-2">
                            @csrf
                            <div>
                                <label class="label" for="year">Year</label>
                                <input id="year" name="year" type="number" min="1900" max="2100" value="{{ old('year') }}" class="input">
                            </div>
                            <div>
                                <label class="label" for="price_amount">Price amount</label>
                                <input id="price_amount" name="price_amount" type="number" step="0.01" min="0" value="{{ old('price_amount') }}" class="input" required>
                            </div>
                            <div>
                                <label class="label" for="currency_code">Currency</label>
                                <input id="currency_code" name="currency_code" value="{{ old('currency_code', 'SAR') }}" class="input" maxlength="3">
                            </div>
                            <div>
                                <label class="label" for="priced_at">Priced at</label>
                                <input id="priced_at" name="priced_at" type="datetime-local" value="{{ old('priced_at') }}" class="input" required>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label" for="source">Source</label>
                                <input id="source" name="source" value="{{ old('source') }}" class="input" placeholder="optional">
                            </div>
                            <div class="sm:col-span-2 flex justify-end"><button class="btn btn-primary btn-sm" type="submit">Add price</button></div>
                        </form>
                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead><tr><th>Year</th><th>Price</th><th>Priced at</th><th>Source</th><th></th></tr></thead>
                                <tbody>
                                    @forelse ($variant->marketPrices as $price)
                                        <tr>
                                            <td>@if ($price->year){{ $price->year }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                                            <td class="font-mono text-xs">{{ number_format((float) $price->price_amount, 2) }} {{ $price->currency_code }}</td>
                                            <td class="text-xs">{{ optional($price->priced_at)->format('Y-m-d H:i') }}</td>
                                            <td>@if ($price->source){{ $price->source }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</td>
                                            <td class="text-end">
                                                <form method="POST" action="{{ route('panel.car-variants.market-prices.destroy', [$variant, $price]) }}" onsubmit="return confirm('Delete this price?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="py-4 text-center text-sm text-slate-500">No market prices.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><div><h3 class="text-sm font-bold text-slate-900 dark:text-white">Fitment usage</h3><p class="text-xs text-slate-500 dark:text-slate-400">Parts linked to this variant (via fitments).</p></div></div>
                    <div class="p-5">
                        @php $variant->loadMissing('fitments.part'); @endphp
                        @if ($variant->fitments->isEmpty())
                            <p class="text-sm text-slate-500">No parts linked to this variant.</p>
                        @else
                            <ul class="space-y-2 text-sm">
                                @foreach ($variant->fitments as $fitment)
                                    <li class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
                                        <div>
                                            <a class="font-mono text-xs font-semibold text-brand-700 hover:underline dark:text-brand-400" href="{{ route('panel.parts.fitments.index', $fitment->part) }}">{{ $fitment->part_number }}</a>
                                            <span class="text-slate-500">- @if ($fitment->part?->name_en){{ $fitment->part->name_en }}@else<span class="text-blue-500 dark:text-blue-400">null</span>@endif</span>
                                        </div>
                                        <a class="btn btn-ghost btn-sm" href="{{ route('panel.parts.fitments.index', $fitment->part) }}">Open</a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
