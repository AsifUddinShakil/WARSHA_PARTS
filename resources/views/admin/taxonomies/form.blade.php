@extends('admin.layouts.app')

@section('title', ($mode === 'create' ? 'New ' : 'Edit ').strtolower($title))
@section('subtitle', $title)

@section('content')
    <div class="max-w-2xl">
        <form method="POST"
              action="{{ $mode === 'create' ? route('panel.taxonomies.store', $type) : route('panel.taxonomies.update', [$type, $row->getKey()]) }}"
              class="card">
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create entry' : 'Update entry' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $title }} part attribute value. This key is referenced by part cards/photos.</p>
                </div>
            </div>

            <div class="space-y-4 p-5">
                @if ($mode === 'edit')
                    <div>
                        <label class="label" for="{{ $keyName }}">{{ $keyName }}</label>
                        <input id="{{ $keyName }}" name="{{ $keyName }}" value="{{ old($keyName, $row->getKey()) }}" class="input font-mono" readonly required>
                        <p class="mt-1 text-xs text-slate-400">UUID key (generated). It cannot be changed after creation.</p>
                    </div>
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400">The {{ $keyName }} UUID is generated automatically on create.</p>
                @endif
                <div>
                    <label class="label" for="name_en">Name (EN)</label>
                    <input id="name_en" name="name_en" value="{{ old('name_en', $row->name_en) }}" class="input">
                </div>
                <div>
                    <label class="label" for="name_ar">Name (AR)</label>
                    <input id="name_ar" name="name_ar" value="{{ old('name_ar', $row->name_ar) }}" class="input" dir="rtl">
                </div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $row->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                    Active
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.taxonomies.index', $type) }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Create entry' : 'Save changes' }}</button>
            </div>
        </form>
    </div>
@endsection
