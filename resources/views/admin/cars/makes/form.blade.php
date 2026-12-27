@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New car make' : 'Edit car make')
@section('subtitle', 'Car make, alternative names, and valuation')

@section('content')
    <div class="max-w-4xl space-y-6">
        <form method="POST" action="{{ $mode === 'create' ? route('panel.car-makes.store') : route('panel.car-makes.update', $make) }}" class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create car make' : 'Update car make' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Make ID is generated as a UUID automatically.</p>
                </div>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                @if ($mode === 'edit')
                    <div class="sm:col-span-2">
                        <label class="label">Make ID</label>
                        <input value="{{ $make->make_id }}" class="input font-mono" readonly>
                    </div>
                @endif
                <div>
                    <label class="label" for="name_en">Name (EN)</label>
                    <input id="name_en" name="name_en" value="{{ old('name_en', $make->name_en) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="name_ar">Name (AR)</label>
                    <input id="name_ar" name="name_ar" dir="rtl" value="{{ old('name_ar', $make->name_ar) }}" class="input">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200 sm:col-span-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-brand-600" @checked(old('is_active', $make->is_active))>
                    Active
                </label>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.car-makes.index') }}" class="btn btn-ghost btn-sm">Back</a>
                <button type="submit" class="btn btn-primary btn-sm">{{ $mode === 'create' ? 'Create make' : 'Save changes' }}</button>
            </div>
        </form>

        @if ($mode === 'edit')
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="card">
                    <div class="card-header"><div><h3 class="text-sm font-bold text-slate-900 dark:text-white">Alternative names</h3><p class="text-xs text-slate-500 dark:text-slate-400">EN/AR alternatives for matching.</p></div></div>
                    <div class="p-5 space-y-4">
                        <form method="POST" action="{{ route('panel.car-makes.alternative-names.store', $make) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <div class="w-28">
                                <label class="label" for="locale">Locale</label>
                                <select id="locale" name="locale" class="input">
                                    <option value="en">en</option>
                                    <option value="ar">ar</option>
                                </select>
                            </div>
                            <div class="min-w-[10rem] flex-1">
                                <label class="label" for="alt_name">Name</label>
                                <input id="alt_name" name="name" value="{{ old('name') }}" class="input" required>
                            </div>
                            <button class="btn btn-primary btn-sm" type="submit">Add</button>
                        </form>

                        <div class="overflow-x-auto">
                            <table class="table">
                                <thead><tr><th>Locale</th><th>Name</th><th></th></tr></thead>
                                <tbody>
                                    @forelse ($make->alternativeNames as $alt)
                                        <tr>
                                            <td class="font-mono text-xs">{{ $alt->locale }}</td>
                                            <td @class(['text-right' => $alt->locale === 'ar']) dir="{{ $alt->locale === 'ar' ? 'rtl' : 'ltr' }}">{{ $alt->name }}</td>
                                            <td class="text-end">
                                                <form method="POST" action="{{ route('panel.car-makes.alternative-names.destroy', [$make, $alt]) }}" onsubmit="return confirm('Delete this alternative name?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="py-4 text-center text-sm text-slate-500">No alternative names.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><div><h3 class="text-sm font-bold text-slate-900 dark:text-white">Taqdeer / valuation</h3><p class="text-xs text-slate-500 dark:text-slate-400">Make-level discount and condition/region factors (same legacy factor meaning). Discount is a ratio (0.25 = 25%).</p></div></div>
                    <form method="POST" action="{{ route('panel.car-makes.valuation.update', $make) }}" class="p-5 space-y-4">
                        @csrf @method('PATCH')
                        <div>
                            <label class="label" for="taqdeer_discount">Taqdeer discount (%)</label>
                            <input id="taqdeer_discount" name="taqdeer_discount" type="number" step="0.01" min="0" max="100" value="{{ old('taqdeer_discount', isset($make->valuationSetting->taqdeer_discount) ? rtrim(rtrim(number_format((float) $make->valuationSetting->taqdeer_discount * 100, 4, '.', ''), '0'), '.') : '0') }}" class="input max-w-xs" placeholder="e.g. 10">
                            <p class="mt-1 text-xs text-slate-500">Enter percent (0 to 100). Stored as ratio internally. Models can override this (model discount wins when set).</p>
                        </div>

                        <div>
                            <div class="mb-2 text-xs font-semibold text-slate-700 dark:text-slate-200">Region factors</div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($regionCodes as $code)
                                    @php $val = optional($make->regionFactors->firstWhere('region_code', $code))->factor; @endphp
                                    <div>
                                        <label class="label" for="rf_{{ $code }}">{{ $code }}</label>
                                        <input id="rf_{{ $code }}" name="region_factors[{{ $code }}]" type="number" step="0.0001" value="{{ old("region_factors.$code", $val) }}" class="input" placeholder="0.0">
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="mb-2 text-xs font-semibold text-slate-700 dark:text-slate-200">Condition factors</div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach ($conditionCodes as $code)
                                    @php $val = optional($make->conditionFactors->firstWhere('condition_code', $code))->factor; @endphp
                                    <div>
                                        <label class="label" for="cf_{{ $code }}">{{ str_replace('_', ' ', $code) }}</label>
                                        <input id="cf_{{ $code }}" name="condition_factors[{{ $code }}]" type="number" step="0.0001" value="{{ old("condition_factors.$code", $val) }}" class="input" placeholder="0.0">
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="btn btn-primary btn-sm">Save valuation</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
