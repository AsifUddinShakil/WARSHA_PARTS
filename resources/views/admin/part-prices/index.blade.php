@extends('admin.layouts.app')

@section('title', 'Part prices')
@section('subtitle', 'All part prices')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Part prices</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $prices->total() }} prices. Open a part to add/edit prices.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('panel.parts.index') }}" class="btn btn-ghost btn-sm">Open parts</a>
                <a href="{{ route('panel.part-prices.create') }}" class="btn btn-primary btn-sm">New price</a>
            </div>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.part-prices.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Part number or source">
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('panel.part-prices.index') }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Part</th>
                        <th>Effective date</th>
                        <th>Amount</th>
                        <th>Currency</th>
                        <th>Source</th>
                        <th>Created by</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prices as $price)
                        <tr>
                            <td class="mono font-semibold"><a class="text-brand-600 hover:underline" href="{{ route('panel.parts.prices.index', $price->part_number) }}">{{ $price->part_number }}</a></td>
                            <td class="mono">{{ optional($price->effective_date)->toDateString() }}</td>
                            <td class="font-semibold">{{ $price->price_amount }}</td>
                            <td>{{ $price->currency_code }}</td>
                            <td>{{ $price->source ?: '-' }}</td>
                            <td class="mono text-xs">{{ $price->created_by ?: 'system' }}</td>
                            <td class="text-end">
                                <a href="{{ route('panel.parts.prices.index', $price->part_number) }}" class="btn btn-ghost btn-sm">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No prices found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($prices->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $prices->links() }}</div>
        @endif
    </div>
@endsection
