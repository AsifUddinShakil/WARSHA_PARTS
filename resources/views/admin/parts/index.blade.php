@extends('admin.layouts.app')

@section('title', 'Parts')
@section('subtitle', 'Part master data')

@section('content')
    <div class="card" x-data="{ openAll: false }">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Parts</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $parts->total() }} parts. Open a part row to view prices, alternatives, and recent activity.</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-ghost btn-sm" @click="openAll = !openAll; document.querySelectorAll('[data-price-group]').forEach((el) => { el.__x.$data.open = openAll; })">
                    <span x-text="openAll ? 'Collapse all' : 'Expand all'"></span>
                </button>
                <a href="{{ route('panel.parts.create') }}" class="btn btn-primary btn-sm">New part</a>
            </div>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.parts.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Part number or name">
                </div>
                <div class="w-48">
                    <label class="label" for="card_id">Card</label>
                    <input id="card_id" name="card_id" value="{{ $filters['card_id'] ?? '' }}" class="input font-mono" placeholder="Card UUID">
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
                <a href="{{ route('panel.parts.index') }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-10"></th>
                        <th>Part number</th>
                        <th>Name</th>
                        <th>Card details</th>
                        <th>Status</th>
                        <th>Prices</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                @forelse ($parts as $part)
                    @php
                        $card = $part->card;
                        $cardDetailsEn = $card ? collect([
                            $card->category?->name_en,
                            $card->name?->name_en,
                            $card->feature?->name_en,
                            $card->option?->name_en,
                            $card->alias?->name_en,
                            $card->location?->name_en,
                        ])->filter(fn ($value) => filled($value))->implode(' - ') : null;
                        $cardDetailsAr = $card ? collect([
                            $card->category?->name_ar,
                            $card->name?->name_ar,
                            $card->feature?->name_ar,
                            $card->option?->name_ar,
                            $card->alias?->name_ar,
                            $card->location?->name_ar,
                        ])->filter(fn ($value) => filled($value))->implode(' - ') : null;
                        $latestPrice = $part->prices->first();
                        $alternatives = $part->alternativeLinksA->map(fn ($link) => $link->partB)->merge($part->alternativeLinksB->map(fn ($link) => $link->partA))->filter()->unique('part_number')->sortBy('part_number')->values();
                        $altCount = $alternatives->count();
                    @endphp
                    <tbody x-data="{ open: false, altsOpen: false }" data-price-group class="border-b border-slate-100 dark:border-slate-800/80">
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                            <td class="w-10 px-3">
                                <button type="button" class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200" @click="open = !open" :aria-expanded="open.toString()" aria-label="Toggle details">
                                    <svg class="h-4 w-4 transition-transform" :class="open ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                    </svg>
                                </button>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <span class="mono font-semibold text-slate-900 dark:text-white">{{ $part->part_number }}</span>
                                    <div class="relative" @click.outside="altsOpen = false">
                                        <button type="button"
                                            class="inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-xs font-semibold {{ $altCount > 0 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30' : 'bg-slate-100 text-slate-400 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-500 dark:ring-slate-700' }}"
                                            @if($altCount > 0) @click="altsOpen = !altsOpen" title="Alternative parts" @else title="No alternative parts" disabled @endif>
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                            </svg>
                                            <span>{{ $altCount }}</span>
                                        </button>
                                        @if ($altCount > 0)
                                            <div x-show="altsOpen" x-cloak class="absolute left-0 z-20 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-2 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                                                <div class="flex items-center justify-between px-2 py-1">
                                                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Alternative parts ({{ $altCount }})</p>
                                                    <button type="button" class="text-slate-400 hover:text-slate-600" @click="altsOpen = false">?</button>
                                                </div>
                                                <div class="max-h-56 space-y-1 overflow-y-auto">
                                                    @foreach ($alternatives as $alt)
                                                        <a href="{{ route('panel.parts.edit', $alt->part_number) }}" class="block rounded-lg px-2 py-2 hover:bg-slate-50 dark:hover:bg-slate-800">
                                                            <div class="flex items-center justify-between gap-2">
                                                                <span class="mono text-xs font-semibold text-primary-700 dark:text-primary-300">{{ $alt->part_number }}</span>
                                                                <span class="text-[11px] text-slate-400">Open</span>
                                                            </div>
                                                            <div class="text-xs text-slate-600 dark:text-slate-300">{{ $alt->name_en }}</div>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="font-semibold text-slate-800 dark:text-slate-100">{{ $part->name_en }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $part->name_ar ?: '—' }}</div>
                            </td>
                            <td class="max-w-md">
                                <div class="text-sm text-slate-700 dark:text-slate-200">{{ $cardDetailsEn ?: '—' }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400" dir="rtl">{{ $cardDetailsAr ?: '—' }}</div>
                            </td>
                            <td>
                                <span @class(['badge', 'badge-success' => $part->is_active, 'badge-muted' => ! $part->is_active])>{{ $part->is_active ? 'active' : 'inactive' }}</span>
                            </td>
                            <td>
                                <div class="text-sm font-medium text-slate-800 dark:text-slate-100">
                                    {{ $part->prices_count }} {{ \Illuminate\Support\Str::plural('price', $part->prices_count) }}
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">
                                    @if ($latestPrice)
                                        Latest {{ number_format((float) $latestPrice->price_amount, 2) }} {{ $latestPrice->currency_code }}
                                        <span class="text-slate-400 dark:text-slate-500">({{ optional($latestPrice->effective_date)->toDateString() }})</span>
                                    @else
                                        No prices yet
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('panel.parts.prices.create', $part) }}" class="btn btn-ghost btn-sm">+ Price</a>
                                    <a href="{{ route('panel.parts.alternatives.index', $part) }}" class="btn btn-ghost btn-sm">Alternatives</a>
                                    <a href="{{ route('panel.parts.fitments.index', $part) }}" class="btn btn-ghost btn-sm">Cars ({{ $part->fitments_count }})</a>
                                    <a href="{{ route('panel.parts.photos.index', $part) }}" class="btn btn-ghost btn-sm">Photos</a>
                                    <a href="{{ route('panel.parts.logs.index', $part) }}" class="btn btn-ghost btn-sm">Log</a>
                                    <a href="{{ route('panel.parts.edit', $part) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('panel.parts.destroy', $part) }}" onsubmit="return confirm('Delete this part?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-sm text-danger-600">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr x-show="open" x-cloak>
                            <td colspan="7" class="bg-slate-50/70 px-4 py-4 dark:bg-slate-950/30">
                                <div class="grid gap-4 xl:grid-cols-2">
                                    <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                                            <div>
                                                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Prices for {{ $part->part_number }}</h3>
                                                <p class="text-xs text-slate-500 dark:text-slate-400">Multiple prices per part, ordered by effective date.</p>
                                            </div>
                                            <a href="{{ route('panel.parts.prices.create', $part) }}" class="btn btn-primary btn-sm">Add price</a>
                                        </div>

                                        @if ($part->prices->isEmpty())
                                            <div class="px-4 py-6 text-sm text-slate-500 dark:text-slate-400">No prices yet for this part.</div>
                                        @else
                                            <div class="overflow-x-auto">
                                                <table class="min-w-full text-sm">
                                                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                                                        <tr>
                                                            <th class="px-4 py-2.5">Effective date</th>
                                                            <th class="px-4 py-2.5">Amount</th>
                                                            <th class="px-4 py-2.5">Currency</th>
                                                            <th class="px-4 py-2.5">Source</th>
                                                            <th class="px-4 py-2.5">Created by</th>
                                                            <th class="px-4 py-2.5 text-end">Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                        @foreach ($part->prices as $price)
                                                            <tr>
                                                                <td class="px-4 py-2.5 font-mono text-xs text-slate-700 dark:text-slate-200">{{ optional($price->effective_date)->toDateString() }}</td>
                                                                <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-white">{{ number_format((float) $price->price_amount, 2) }}</td>
                                                                <td class="px-4 py-2.5 text-slate-700 dark:text-slate-200">{{ $price->currency_code }}</td>
                                                                <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">{{ $price->source ?: '—' }}</td>
                                                                <td class="px-4 py-2.5 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $price->created_by ?: 'system' }}</td>
                                                                <td class="px-4 py-2.5">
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
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="space-y-4">
                                        <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                                                <div>
                                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Car fitments for {{ $part->part_number }}</h3>
                                                    <p class="text-xs text-slate-500 dark:text-slate-400">Linked makes/models/variants (fitment targets).</p>
                                                </div>
                                                <a href="{{ route('panel.parts.fitments.index', $part) }}" class="btn btn-ghost btn-sm">Manage</a>
                                            </div>
                                            @if ($part->fitments->isEmpty())
                                                <div class="px-4 py-6 text-sm text-slate-500 dark:text-slate-400">No car fitments linked.</div>
                                            @else
                                                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                                    @foreach ($part->fitments as $fitment)
                                                        @php
                                                            $label = match($fitment->fitment_level) {
                                                                'make' => $fitment->make?->name_en ?: 'Make',
                                                                'model' => ($fitment->carModel?->make?->name_en ? $fitment->carModel->make->name_en.' - ' : '').($fitment->carModel?->name_en ?: 'Model'),
                                                                'variant' => ($fitment->variant?->carModel?->make?->name_en ? $fitment->variant->carModel->make->name_en.' - ' : '').($fitment->variant?->carModel?->name_en ?: 'Variant').($fitment->variant?->year_from ? ' ('.$fitment->variant->year_from.($fitment->variant->year_to ? '-'.$fitment->variant->year_to : '').')' : ''),
                                                                default => $fitment->fitment_level,
                                                            };
                                                        @endphp
                                                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                                                            <div class="min-w-0">
                                                                <div class="flex items-center gap-2">
                                                                    <span class="badge badge-muted">{{ $fitment->fitment_level }}</span>
                                                                    <span class="truncate text-sm text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                                                </div>
                                                                @if ($fitment->notes)<div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $fitment->notes }}</div>@endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>

                                        <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                                                <div>
                                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Alternatives for {{ $part->part_number }}</h3>
                                                    <p class="text-xs text-slate-500 dark:text-slate-400">Two-way links. Linking here also shows on the other part.</p>
                                                </div>
                                                <a href="{{ route('panel.parts.alternatives.index', $part) }}" class="btn btn-ghost btn-sm">Manage</a>
                                            </div>
                                            <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                                                <form method="POST" action="{{ route('panel.parts.alternatives.store', $part) }}" class="flex flex-wrap items-end gap-2">
                                                    @csrf
                                                    <div class="min-w-[14rem] flex-1">
                                                        <label class="label" for="alt-{{ $part->part_number }}">Link alternative part</label>
                                                        <input id="alt-{{ $part->part_number }}" name="alternative_part_number" list="parts-list-{{ $part->part_number }}" class="input font-mono" placeholder="Part number" required>
                                                        <datalist id="parts-list-{{ $part->part_number }}">
                                                            @foreach ($allParts as $p)
                                                                @if ($p->part_number !== $part->part_number)
                                                                    <option value="{{ $p->part_number }}">{{ $p->name_en }}</option>
                                                                @endif
                                                            @endforeach
                                                        </datalist>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary btn-sm">Link</button>
                                                </form>
                                            </div>
                                            @if ($alternatives->isEmpty())
                                                <div class="px-4 py-6 text-sm text-slate-500 dark:text-slate-400">No alternative parts linked.</div>
                                            @else
                                                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                                    @foreach ($alternatives as $alt)
                                                        @php
                                                            $altCard = $alt->card;
                                                            $altCardDetails = $altCard ? collect([$altCard->category?->name_en,$altCard->name?->name_en,$altCard->feature?->name_en,$altCard->option?->name_en,$altCard->alias?->name_en,$altCard->location?->name_en])->filter(fn($v)=>filled($v))->implode(' - ') : null;
                                                        @endphp
                                                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                                                            <div class="min-w-0">
                                                                <div class="flex items-center gap-2">
                                                                    <a href="{{ route('panel.parts.edit', $alt->part_number) }}" class="mono text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">{{ $alt->part_number }}</a>
                                                                    <span class="text-sm text-slate-700 dark:text-slate-200">{{ $alt->name_en }}</span>
                                                                </div>
                                                                <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $altCardDetails ?: ($alt->name_ar ?: '—') }}</div>
                                                            </div>
                                                            <form method="POST" action="{{ route('panel.parts.alternatives.destroy', [$part, $alt->part_number]) }}" onsubmit="return confirm('Unlink this alternative? This only removes the link.')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-ghost btn-sm text-danger-600">Unlink</button>
                                                            </form>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>

                                        <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                            <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                                                <div>
                                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Recent activity</h3>
                                                    <p class="text-xs text-slate-500 dark:text-slate-400">Latest actions for this part.</p>
                                                </div>
                                                <a href="{{ route('panel.parts.logs.index', $part) }}" class="btn btn-ghost btn-sm">Full log</a>
                                            </div>
                                            @if ($part->logs->isEmpty())
                                                <div class="px-4 py-6 text-sm text-slate-500 dark:text-slate-400">No activity yet.</div>
                                            @else
                                                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                                    @foreach ($part->logs as $log)
                                                        <div class="px-4 py-3">
                                                            <div class="flex items-center justify-between gap-3">
                                                                <p class="text-sm text-slate-800 dark:text-slate-100">{{ $log->message ?: $log->action }}</p>
                                                                <span class="shrink-0 text-[11px] text-slate-400">{{ optional($log->created_at)->format('Y-m-d H:i') }}</span>
                                                            </div>
                                                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"><span class="font-mono">{{ $log->action }}</span> — {{ $log->actor_email ?: 'system' }}</p>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                @empty
                    <tbody>
                        <tr><td colspan="7" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No parts found.</td></tr>
                    </tbody>
                @endforelse
            </table>
        </div>
        @if ($parts->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $parts->links() }}</div>
        @endif
    </div>
@endsection
