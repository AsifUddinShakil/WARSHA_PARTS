@extends('admin.layouts.app')

@section('title', 'Account roles')
@section('subtitle', 'Role assignments by email')

@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-1">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Assign role</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Assigning an existing pair updates it.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('panel.account-roles.store') }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <label class="label" for="email">Account email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" placeholder="user@example.com" required>
                </div>
                <div>
                    <label class="label" for="role_code">Role</label>
                    <select id="role_code" name="role_code" class="input" required>
                        <option value="">Select role…</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->code }}" @selected(old('role_code') === $role->code)>{{ $role->name }} ({{ $role->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="reason">Reason</label>
                    <input id="reason" name="reason" value="{{ old('reason') }}" class="input" placeholder="Optional">
                </div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                    Assignment is active
                </label>
                <button type="submit" class="btn btn-primary w-full">Assign role</button>
            </form>
        </div>

        <div class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Assignments</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $assignments->total() }} account-role links</p>
                </div>
            </div>

            <div class="border-b border-slate-200 p-4 dark:border-slate-800">
                <form method="GET" action="{{ route('panel.account-roles.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label class="label" for="filter-email">Email</label>
                        <input id="filter-email" name="email" value="{{ $filters['email'] ?? '' }}" class="input" placeholder="user@example.com">
                    </div>
                    <div>
                        <label class="label" for="filter-role">Role</label>
                        <select id="filter-role" name="role_code" class="input">
                            <option value="">All</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->code }}" @selected(($filters['role_code'] ?? '') === $role->code)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="filter-active">Status</label>
                        <select id="filter-active" name="is_active" class="input">
                            <option value="">All</option>
                            <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                            <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a href="{{ route('panel.account-roles.index') }}" class="btn btn-ghost">Reset</a>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assignments as $assignment)
                            <tr>
                                <td class="font-semibold text-slate-800 dark:text-slate-100">{{ $assignment->email }}</td>
                                <td>
                                    <span class="badge badge-brand">{{ $assignment->role?->name ?? '—' }}</span>
                                    <div class="mono">{{ $assignment->role?->code }}</div>
                                </td>
                                <td class="max-w-xs truncate text-xs text-slate-500 dark:text-slate-400">{{ $assignment->reason ?: '—' }}</td>
                                <td>
                                    <span @class(['badge', 'badge-success' => $assignment->is_active, 'badge-muted' => ! $assignment->is_active])>
                                        {{ $assignment->is_active ? 'active' : 'inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        <form method="POST" action="{{ route('panel.account-roles.update', $assignment->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $assignment->is_active ? 0 : 1 }}">
                                            <button type="submit" @class(['btn btn-sm', 'btn-ghost' => $assignment->is_active, 'btn-gold' => ! $assignment->is_active])>
                                                {{ $assignment->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('panel.account-roles.destroy', $assignment->id) }}" onsubmit="return confirm('Remove this role assignment?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No assignments found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($assignments->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
