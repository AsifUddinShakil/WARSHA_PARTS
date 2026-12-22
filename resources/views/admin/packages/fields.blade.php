@extends('admin.layouts.app')

@section('title', 'Package response fields')
@section('subtitle', $package->name . ' · ' . $serviceKey)

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ route('panel.packages.fields.update', ['package' => $package->id, 'serviceKey' => $serviceKey]) }}" class="card">
            @csrf
            @method('PUT')

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Response field visibility</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Checked fields are visible to organizations on this package. If no field is checked, the full payload is returned.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('panel.packages.edit', $package->id) }}" class="btn btn-ghost btn-sm">Back</a>
                    <button class="btn btn-primary btn-sm" type="submit">Save</button>
                </div>
            </div>

            @if (empty($matrix['fields']))
                <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    No response fields are configured for <span class="mono">{{ $serviceKey }}</span>. Add them under Response fields first.
                </div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($matrix['fields'] as $field)
                        <label class="flex items-center justify-between gap-3 px-5 py-3">
                            <span>
                                <span class="mono text-sm text-slate-800 dark:text-slate-100">{{ $field['field_key'] }}</span>
                                <span class="ms-2 text-xs text-slate-400">{{ $field['label'] }}</span>
                            </span>
                            <input type="hidden" name="visible[{{ $field['field_key'] }}]" value="0">
                            <input type="checkbox" name="visible[{{ $field['field_key'] }}]" value="1" @checked($matrix['rows'][$field['field_key']] ?? false) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                        </label>
                    @endforeach
                </div>
            @endif
        </form>
    </div>
@endsection
