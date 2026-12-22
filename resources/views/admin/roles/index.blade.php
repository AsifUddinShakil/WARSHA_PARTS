@extends('admin.layouts.app')

@section('title', 'Roles')
@section('subtitle', 'Fixed role catalog')

@section('content')
    <div class="mb-4 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800 dark:border-brand-400/30 dark:bg-brand-400/10 dark:text-brand-100">
        Role codes are fixed and referenced by account assignments and response-field visibility. You can change names, priority and active state.
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $role)
            <form method="POST" action="{{ route('panel.roles.update', $role->id) }}" class="card flex flex-col">
                @csrf
                @method('PATCH')

                <div class="card-header">
                    <div>
                        <span class="mono font-semibold">{{ $role->code }}</span>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Priority {{ $role->priority }}</p>
                    </div>
                    @if ($role->code === 'super_admin')
                        <span class="badge badge-brand">protected</span>
                    @endif
                </div>

                <div class="flex-1 space-y-4 p-5">
                    <div>
                        <label class="label" for="name-{{ $role->id }}">Name</label>
                        <input id="name-{{ $role->id }}" name="name" value="{{ old('name', $role->name) }}" class="input" required>
                    </div>
                    <div>
                        <label class="label" for="description-{{ $role->id }}">Description</label>
                        <input id="description-{{ $role->id }}" name="description" value="{{ old('description', $role->description) }}" class="input">
                    </div>
                    <div>
                        <label class="label" for="priority-{{ $role->id }}">Priority</label>
                        <input id="priority-{{ $role->id }}" name="priority" type="number" min="0" value="{{ old('priority', $role->priority) }}" class="input" required>
                    </div>
                    <input type="hidden" name="is_active" value="0">
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="is_active" value="1" @checked($role->is_active) @disabled($role->code === 'super_admin') class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                        Active
                    </label>
                </div>

                <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                    <button type="submit" class="btn btn-primary w-full">Save role</button>
                </div>
            </form>
        @endforeach
    </div>
@endsection
