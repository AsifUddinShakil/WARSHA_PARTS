@extends('admin.layouts.app')

@section('title', 'New part price')
@section('subtitle', 'Part price')

@section('content')
    <div class="max-w-4xl">
        <form method="POST" action="{{ route('panel.part-prices.store') }}" class="card"
            x-data="{
                partNumber: @js(old('part_number', '')),
                partExists: @js(old('part_number') ? (bool) \App\Models\Part::query()->where('part_number', old('part_number'))->exists() : false),
                checked: @js((bool) old('part_number') || $errors->has('name_en')),
                foundName: @js(old('part_number') ? optional(\App\Models\Part::query()->where('part_number', old('part_number'))->first(['name_en']))->name_en : null),
                loading: false,
                createPart: @js((bool) old('create_part', false) || (bool) old('name_en') || ($errors->has('name_en') && ! (old('part_number') && \App\Models\Part::query()->where('part_number', old('part_number'))->exists()))),
                showDetails() { return this.checked && !this.partExists && this.createPart; },
                async lookup() {
                    const value = this.partNumber.trim();
                    if (!value) { this.checked = false; this.partExists = false; this.foundName = null; this.createPart = false; return; }
                    this.loading = true;
                    try {
                        const res = await fetch(`{{ route('panel.part-prices.lookup') }}?part_number=${encodeURIComponent(value)}`, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        this.checked = true;
                        this.partExists = !!data.found;
                        this.foundName = data.found ? (data.part.name_en || '') : null;
                        this.createPart = !data.found;
                    } catch (e) {
                        this.checked = false;
                    } finally {
                        this.loading = false;
                    }
                }
            }">
            @csrf
            <input type="hidden" name="create_part" :value="(showDetails()) ? 1 : 0">

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Add part price</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Add a price for an existing part, or create the part and its price in one step.</p>
                </div>
            </div>

            <div class="space-y-5 p-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label" for="part_number">Part number</label>
                        <div class="flex gap-2">
                            <input id="part_number" name="part_number" x-model="partNumber" @blur="lookup()" class="input font-mono" required placeholder="e.g. BRK-001" autocomplete="off">
                            <button type="button" class="btn btn-ghost whitespace-nowrap border border-slate-200 dark:border-slate-700" @click="lookup()" :disabled="loading">
                                <span x-text="loading ? 'Checking…' : 'Check part'"></span>
                            </button>
                        </div>
                        <p class="mt-1 text-xs text-slate-400">Enter the part number. If it does not exist, the part details section opens below.</p>

                        <div class="mt-2" x-show="checked" x-cloak>
                            <span x-show="partExists" class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30">
                                Existing part found<span x-show="foundName" x-text="': ' + foundName"></span>. Only the price will be added.
                            </span>
                            <div x-show="!partExists" class="flex flex-wrap items-center gap-3">
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">
                                    Part not found.
                                </span>
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                                    <input type="checkbox" x-model="createPart" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                                    Create this part with the price
                                </label>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="label" for="price_amount">Price amount</label>
                        <input id="price_amount" name="price_amount" value="{{ old('price_amount') }}" class="input" type="number" step="0.01" min="0" required>
                    </div>
                    <div>
                        <label class="label" for="currency_code">Currency</label>
                        <input id="currency_code" name="currency_code" value="{{ old('currency_code', 'SAR') }}" class="input font-mono" maxlength="3" required>
                    </div>
                    <div>
                        <label class="label" for="effective_date">Effective date</label>
                        <input id="effective_date" name="effective_date" value="{{ old('effective_date') }}" class="input" type="date" required>
                    </div>
                    <div>
                        <label class="label" for="source">Source</label>
                        <input id="source" name="source" value="{{ old('source') }}" class="input" maxlength="50" placeholder="manual / supplier / import">
                        <p class="mt-1 text-xs text-slate-400">Optional free text. No fixed list.</p>
                    </div>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50/40 dark:border-amber-500/30 dark:bg-amber-500/5" x-show="showDetails()" x-cloak>
                    <div class="flex items-start justify-between gap-4 border-b border-amber-200 px-4 py-3 dark:border-amber-500/30">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">New part details</h3>
                            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">This part number does not exist yet. These fields create the part record. The price above will be saved for it in the same action.</p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-200 dark:bg-slate-900 dark:text-amber-300 dark:ring-amber-500/30">Will create part</span>
                    </div>
                    <div class="grid gap-4 p-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="name_en">Name (EN) <span class="text-rose-500">*</span></label>
                            <input id="name_en" name="name_en" value="{{ old('name_en') }}" class="input" :required="showDetails()" placeholder="English name">
                        </div>
                        <div>
                            <label class="label" for="name_ar">Name (AR)</label>
                            <input id="name_ar" name="name_ar" value="{{ old('name_ar') }}" class="input" dir="rtl" placeholder="الاسم بالعربية">
                        </div>
                        <div>
                            <label class="label" for="card_id">Card</label>
                            <select id="card_id" name="card_id" class="input">
                                <option value="">No card</option>
                                @foreach ($cards as $card)
                                    <option value="{{ $card->card_id }}" @selected(old('card_id') === $card->card_id)>{{ $card->card_id }} ({{ $card->category_id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="origin">Origin</label>
                            <input id="origin" name="origin" value="{{ old('origin') }}" class="input" placeholder="e.g. OEM / aftermarket">
                        </div>
                        <div class="flex items-end">
                            <label class="flex items-center gap-2 pb-2 text-sm text-slate-600 dark:text-slate-300">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                                Active
                            </label>
                        </div>
                        <div></div>
                        <div><label class="label" for="weight">Weight</label><input id="weight" name="weight" value="{{ old('weight') }}" class="input" type="number" step="0.001" min="0"></div>
                        <div><label class="label" for="length">Length</label><input id="length" name="length" value="{{ old('length') }}" class="input" type="number" step="0.001" min="0"></div>
                        <div><label class="label" for="width">Width</label><input id="width" name="width" value="{{ old('width') }}" class="input" type="number" step="0.001" min="0"></div>
                        <div><label class="label" for="height">Height</label><input id="height" name="height" value="{{ old('height') }}" class="input" type="number" step="0.001" min="0"></div>
                    </div>
                </div>

                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200" x-show="checked && partExists" x-cloak>
                    <span class="font-semibold">Part exists.</span> Only the price will be added to <span class="font-mono" x-text="partNumber"></span><span x-show="foundName" x-text="' (' + foundName + ')'"></span>. No part fields needed.
                </div>
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="showDetails() ? 'This will create the part and the price together.' : 'This will create the price.'"></p>
                <div class="flex items-center gap-2">
                    <a href="{{ route('panel.part-prices.index') }}" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary" x-text="showDetails() ? 'Create part + price' : 'Create price'"></button>
                </div>
            </div>
        </form>
    </div>
@endsection