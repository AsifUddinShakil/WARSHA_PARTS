@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New car model' : 'Edit car model')
@section('subtitle', 'Car model and alternative names')

@section('content')
    <div class="max-w-4xl space-y-6">
        <form method="POST" action="{{ $mode === 'create' ? route('panel.car-models.store') : route('panel.car-models.update', $model) }}" class="card">
            @csrf
            @if ($mode === 'edit') @method('PATCH') @endif
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create car model' : 'Update car model' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Model belongs to a make. Taqdeer discount overrides the make discount when set.</p>
                </div>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                @if ($mode === 'edit')
                    <div class="sm:col-span-2">
                        <label class="label">Model ID</label>
                        <input value="{{ $model->model_id }}" class="input font-mono" readonly>
                    </div>
                @endif
                <div>
                    <label class="label" for="make_id">Make</label>
                    <select id="make_id" name="make_id" class="input" @disabled($mode === 'edit') required>
                        <option value="">Select make?</option>
                        @foreach ($makes as $make)
                            <option value="{{ $make->make_id }}" @selected(old('make_id', $model->make_id) === $make->make_id)>{{ $make->name_en }}</option>
                        @endforeach
                    </select>
                    @if ($mode === 'edit')
                        <p class="mt-1 text-xs text-slate-500">Make is locked after creation (fitment integrity).</p>
                    @endif
                </div>
                <div>
                    <label class="label" for="class">Class (optional)</label>
                    <input id="class" name="class" value="{{ old('class', $model->class) }}" class="input">
                </div>
                <div>
                    <label class="label" for="name_en">Name (EN)</label>
                    <input id="name_en" name="name_en" value="{{ old('name_en', $model->name_en) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="name_ar">Name (AR)</label>
                    <input id="name_ar" name="name_ar" dir="rtl" value="{{ old('name_ar', $model->name_ar) }}" class="input">
                </div>
                <div>
                    <label class="label" for="taqdeer_discount">Taqdeer discount (%, optional override)</label>
                    <input id="taqdeer_discount" name="taqdeer_discount" type="number" step="0.01" min="0" max="100" value="{{ old('taqdeer_discount', $model->taqdeer_discount !== null ? rtrim(rtrim(number_format((float) $model->taqdeer_discount * 100, 4, '.', ''), '0'), '.') : '') }}" class="input" placeholder="inherit from make (e.g. 10)">
                    <p class="mt-1 text-xs text-slate-500">Enter percent (0 to 100). Leave empty to inherit make discount.</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200 sm:col-span-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-brand-600" @checked(old('is_active', $model->is_active))>
                    Active
                </label>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.car-models.index') }}" class="btn btn-ghost btn-sm">Back</a>
                <button type="submit" class="btn btn-primary btn-sm">{{ $mode === 'create' ? 'Create model' : 'Save changes' }}</button>
            </div>
        </form>

        @if ($mode === 'edit')
            <div class="card max-w-2xl">
                <div class="card-header"><div><h3 class="text-sm font-bold text-slate-900 dark:text-white">Alternative names</h3><p class="text-xs text-slate-500 dark:text-slate-400">EN/AR alternatives for matching.</p></div></div>
                <div class="p-5 space-y-4">
                    <form method="POST" action="{{ route('panel.car-models.alternative-names.store', $model) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div class="w-28">
                            <label class="label" for="locale">Locale</label>
                            <select id="locale" name="locale" class="input"><option value="en">en</option><option value="ar">ar</option></select>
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
                                @forelse ($model->alternativeNames as $alt)
                                    <tr>
                                        <td class="font-mono text-xs">{{ $alt->locale }}</td>
                                        <td @class(['text-right' => $alt->locale === 'ar']) dir="{{ $alt->locale === 'ar' ? 'rtl' : 'ltr' }}">{{ $alt->name }}</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('panel.car-models.alternative-names.destroy', [$model, $alt]) }}" onsubmit="return confirm('Delete this alternative name?')">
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
        @endif
    </div>
@endsection
