@extends('admin.layouts.app')

@section('title', 'Prices · '.$part->part_number)
@section('subtitle', 'Part prices')

@section('content')
    <div class="space-y-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Prices for {{ $part->part_number }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $part->name_en }} · unique by part_number + effective_date</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('panel.parts.index') }}" class="btn btn-ghost btn-sm">Back</a>
                    <a href="{{ route('panel.parts.prices.create', $part) }}" class="btn btn-primary btn-sm">New price</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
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
                                <td class="mono">{{ optional($price->effective_date)->toDateString() }}</td>
                                <td class="font-semibold">{{ $price->price_amount }}</td>
                                <td>{{ $price->currency_code }}</td>
                                <td>{{ $price->source ?: '—' }}</td>
                                <td class="mono text-xs">{{ $price->created_by ?: 'system' }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('panel.parts.prices.edit', [$part, $price]) }}" class="btn btn-ghost btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('panel.parts.prices.destroy', [$part, $price]) }}" onsubmit="return confirm('Delete this price?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-sm text-danger-600">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No prices found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($prices->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $prices->links() }}</div>
            @endif
        </div>
    </div>
@endsection
