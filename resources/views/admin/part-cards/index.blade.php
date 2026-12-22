@extends('admin.layouts.app')

@section('title', 'Part cards')
@section('subtitle', 'Card master data used by parts')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Part cards</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $cards->total() }} cards · each part can reference one card</p>
            </div>
            <a href="{{ route('panel.part-cards.create') }}" class="btn btn-primary btn-sm">New card</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.part-cards.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Card, category, name">
                </div>
                <div class="w-44">
                    <label class="label" for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('panel.part-cards.index') }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Card ID</th>
                        <th>Category</th>
                        <th>Name</th>
                        <th>Part position</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cards as $card)
                        <tr>
                            <td class="mono font-semibold">{{ $card->card_id }}</td>
                            <td>{{ $card->category?->name_en ?: $card->category_id }}</td>
                            <td>{{ $card->name?->name_en ?: ($card->name_id ?: '—') }}</td>
                            <td class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $card->location?->name_en ?: ($card->location_id ?: '—') }}
                            </td>
                            <td>
                                <span @class(['badge', 'badge-success' => $card->is_active, 'badge-muted' => ! $card->is_active])>
                                    {{ $card->is_active ? 'active' : 'inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('panel.parts.index', ['card_id' => $card->card_id]) }}" class="btn btn-ghost btn-sm">Parts</a>
                                    <a href="{{ route('panel.part-cards.edit', $card) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('panel.part-cards.destroy', $card) }}" onsubmit="return confirm('Delete this card?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-sm text-danger-600">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No part cards found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cards->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $cards->links() }}</div>
        @endif
    </div>
@endsection
