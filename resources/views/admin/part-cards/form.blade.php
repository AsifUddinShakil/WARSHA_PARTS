@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New part card' : 'Edit part card')
@section('subtitle', 'Part card master data')

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ $mode === 'create' ? route('panel.part-cards.store') : route('panel.part-cards.update', $card) }}" class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create part card' : 'Update part card' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Card ID is generated as a UUID automatically. `parts.card_id` references this card.</p>
                </div>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2">
                @if ($mode === 'edit')
                    <div>
                        <label class="label" for="card_id">Card ID</label>
                        <input id="card_id" value="{{ $card->card_id }}" class="input font-mono" readonly>
                    </div>
                @endif
                <div>
                    <label class="label" for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="input font-mono" required>
                        <option value="">— Select —</option>
                        @foreach ($categories ?? [] as $category)
                            <option value="{{ $category['key'] }}" @selected(old('category_id', $card->category_id) === $category['key'])>
                                {{ $category['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="name_id">Name</label>
                    <select id="name_id" name="name_id" class="input font-mono">
                        <option value="">— None —</option>
                        @foreach ($names ?? [] as $name)
                            <option value="{{ $name['key'] }}" @selected(old('name_id', $card->name_id) === $name['key'])>
                                {{ $name['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="feature_id">Feature</label>
                    <select id="feature_id" name="feature_id" class="input font-mono">
                        <option value="">— None —</option>
                        @foreach ($features ?? [] as $feature)
                            <option value="{{ $feature['key'] }}" @selected(old('feature_id', $card->feature_id) === $feature['key'])>
                                {{ $feature['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="option_id">Option</label>
                    <select id="option_id" name="option_id" class="input font-mono">
                        <option value="">— None —</option>
                        @foreach ($options ?? [] as $option)
                            <option value="{{ $option['key'] }}" @selected(old('option_id', $card->option_id) === $option['key'])>
                                {{ $option['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="alias_id">Alias</label>
                    <select id="alias_id" name="alias_id" class="input font-mono">
                        <option value="">— None —</option>
                        @foreach ($aliases ?? [] as $alias)
                            <option value="{{ $alias['key'] }}" @selected(old('alias_id', $card->alias_id) === $alias['key'])>
                                {{ $alias['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="location_id">Part position</label>
                    <select id="location_id" name="location_id" class="input font-mono">
                        <option value="">— None —</option>
                        @foreach ($locations ?? [] as $position)
                            <option value="{{ $position['key'] }}" @selected(old('location_id', $card->location_id) === $position['key'])>
                                {{ $position['label'] }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">FR, FL, FC, MR, MC, ML, RR, RC, RL — where the part sits in the car.</p>
                </div>
                <div class="sm:col-span-2 flex flex-wrap gap-6">
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                        <input type="hidden" name="is_electrical" value="0">
                        <input type="checkbox" name="is_electrical" value="1" @checked(old('is_electrical', $card->is_electrical)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                        Electrical
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $card->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                        Active
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.part-cards.index') }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create card' : 'Save changes' }}</button>
            </div>
        </form>
    </div>
@endsection
