@extends('admin.layouts.app')

@section('title', 'Response fields')
@section('subtitle', $service->service_name . ' · ' . $service->service_key)

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('panel.response-fields.index') }}" class="btn btn-ghost btn-sm">&larr; All services</a>
        <div class="flex items-center gap-2">
            <span class="mono">{{ $service->service_key }}</span>
            <span @class(['badge', 'badge-success' => $service->is_active, 'badge-muted' => ! $service->is_active])>{{ $service->is_active ? 'active' : 'inactive' }}</span>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-1">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Add response field</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Field keys map to JSON properties.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('panel.response-fields.fields.store', $service->service_key) }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <label class="label" for="field_key">Field key</label>
                    <input id="field_key" name="field_key" value="{{ old('field_key') }}" class="input font-mono" placeholder="engine_number" required>
                </div>
                <div>
                    <label class="label" for="label">Label</label>
                    <input id="label" name="label" value="{{ old('label') }}" class="input" placeholder="Engine number">
                </div>
                <div>
                    <label class="label" for="sort_order">Sort order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', 0) }}" class="input">
                </div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                    Field is active
                </label>
                <button type="submit" class="btn btn-primary w-full">Save field</button>
            </form>
        </div>

        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Fields</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $fields->count() }} configured fields</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Label</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($fields as $field)
                            <tr x-data="{ edit: false }">
                                <td><span class="mono font-semibold">{{ $field->field_key }}</span></td>
                                <td>
                                    <span x-show="! edit">{{ $field->label ?: '—' }}</span>
                                    <input x-cloak x-show="edit" form="field-{{ $field->id }}" name="label" value="{{ $field->label }}" class="input">
                                </td>
                                <td>
                                    <span x-show="! edit">{{ $field->sort_order }}</span>
                                    <input x-cloak x-show="edit" form="field-{{ $field->id }}" name="sort_order" type="number" min="0" value="{{ $field->sort_order }}" class="input w-24">
                                </td>
                                <td>
                                    <form id="field-{{ $field->id }}" method="POST" action="{{ route('panel.response-fields.fields.update', $field->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="0">
                                        <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                            <input type="checkbox" name="is_active" value="1" form="field-{{ $field->id }}" @checked($field->is_active) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                                            active
                                        </label>
                                    </form>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" class="btn btn-ghost btn-sm" x-show="! edit" @click="edit = true">Edit</button>
                                        <button type="submit" form="field-{{ $field->id }}" class="btn btn-primary btn-sm" x-cloak x-show="edit">Save</button>
                                        <button type="button" class="btn btn-ghost btn-sm" x-cloak x-show="edit" @click="edit = false">Cancel</button>
                                        <form method="POST" action="{{ route('panel.response-fields.fields.destroy', $field->id) }}" onsubmit="return confirm('Delete this field?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No fields configured for this service.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($fields->isNotEmpty() && $roles->isNotEmpty())
        <form method="POST" action="{{ route('panel.response-fields.matrix', $service->service_key) }}" class="card mt-6">
            @csrf
            @method('PUT')
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Role visibility matrix</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Checked fields are visible to that role in API responses.</p>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Save visibility</button>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th class="sticky start-0 bg-slate-50 dark:bg-slate-900">Field</th>
                            @foreach ($roles as $role)
                                <th class="text-center">{{ $role->name }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fields as $field)
                            <tr>
                                <td class="sticky start-0 bg-white dark:bg-slate-900">
                                    <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $field->label ?: $field->field_key }}</div>
                                    <div class="mono">{{ $field->field_key }}</div>
                                </td>
                                @foreach ($roles as $role)
                                    <td class="text-center">
                                        <input type="hidden" name="visible[{{ $field->field_key }}][{{ $role->code }}]" value="0">
                                        <input type="checkbox" name="visible[{{ $field->field_key }}][{{ $role->code }}]" value="1" @checked($matrix[$field->field_key][$role->code] ?? false) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>
    @endif
@endsection
