@extends('admin.layouts.app')

@section('title', 'Organizations')
@section('subtitle', 'External partner accounts and subscriptions')

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Organizations" :value="$counts['total']" :hint="$counts['active'] . ' active · ' . $counts['archived'] . ' archived'" tone="brand" />
        <x-stat label="Active organizations" :value="$counts['active']" hint="Partner realm, separate from platform users" tone="success" />
        <x-stat label="Expiring subscriptions" :value="$counts['expiring']" hint="Within the next 30 days" tone="gold" />
        <x-stat label="Archived" :value="$counts['archived']" hint="Accounts disabled on archive" tone="danger" />
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Organizations</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $organizations->total() }} partner organizations · each has its own token, package and per-service quotas</p>
            </div>
            <a href="{{ route('panel.organizations.create') }}" class="btn btn-primary btn-sm">New organization</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.organizations.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Name, Arabic name or org id">
                </div>
                <div>
                    <label class="label" for="state">State</label>
                    <select id="state" name="state" class="input">
                        <option value="">All</option>
                        @foreach (\App\Models\Org::states() as $state)
                            <option value="{{ $state }}" @selected(($filters['state'] ?? '') === $state)>{{ ucfirst($state) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    <a href="{{ route('panel.organizations.index') }}" class="btn btn-ghost">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Organization</th>
                        <th>Org ID</th>
                        <th>Members</th>
                        <th>State</th>
                        <th>Subscription</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($organizations as $org)
                        @php $current = $org->currentSubscription(); @endphp
                        <tr>
                            <td>
                                <a href="{{ route('panel.organizations.show', $org->org_id) }}" class="font-semibold text-brand-700 hover:underline dark:text-brand-300">
                                    {{ $org->name }}
                                </a>
                                @if ($org->name_ar)
                                    <div class="text-xs text-slate-400">{{ $org->name_ar }}</div>
                                @endif
                            </td>
                            <td class="mono max-w-[12rem] truncate text-xs">{{ $org->org_id }}</td>
                            <td class="text-sm">{{ $org->accounts_count }}</td>
                            <td>
                                <span @class([
                                    'badge',
                                    'badge-success' => $org->state === 'active',
                                    'badge-muted' => $org->state === 'inactive',
                                    'badge-danger' => $org->state === 'archive',
                                ])>{{ $org->state }}</span>
                            </td>
                            <td class="text-xs">
                                @if ($current)
                                    <div class="font-semibold">{{ $current->package?->name ?? 'No package' }}</div>
                                    <div @class(['text-slate-400', 'text-danger-600 dark:text-red-300' => ! $current->isUsable()])>
                                        {{ $current->status }} · expires {{ optional($current->dt_expire)->format('Y-m-d') }}
                                    </div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('panel.organizations.show', $org->org_id) }}" class="btn btn-ghost btn-sm">Manage</a>
                                    <a href="{{ route('panel.organizations.edit', $org->org_id) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('panel.organizations.toggle-active', $org->org_id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-ghost btn-sm">{{ $org->state === 'active' ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No organizations found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($organizations->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $organizations->links() }}
            </div>
        @endif
    </div>
@endsection
