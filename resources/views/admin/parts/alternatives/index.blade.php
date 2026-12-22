@extends('admin.layouts.app')

@section('title', 'Alternatives · '.$part->part_number)
@section('subtitle', 'Manage two-way alternative parts')

@section('content')
    <div class="mb-4 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Alternatives for {{ $part->part_number }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $part->name_en }}. Links are two-way (linking here also links the other part).</p>
        </div>
        <a href="{{ route('panel.parts.index') }}" class="btn btn-ghost btn-sm">Back to parts</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-1">
            <div class="card-header"><h3 class="text-sm font-bold text-slate-900 dark:text-white">Link alternative</h3></div>
            <form method="POST" action="{{ route('panel.parts.alternatives.store', $part) }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <label class="label" for="alternative_part_number">Alternative part number</label>
                    <input id="alternative_part_number" name="alternative_part_number" list="all-parts" value="{{ old('alternative_part_number') }}" class="input font-mono" placeholder="Select or type part number" required>
                    <datalist id="all-parts">
                        @foreach ($allParts as $p)
                            <option value="{{ $p->part_number }}">{{ $p->name_en }}</option>
                        @endforeach
                    </datalist>
                    <p class="mt-1 text-xs text-slate-500">The link is mutual: both parts become alternatives of each other.</p>
                </div>
                <button type="submit" class="btn btn-primary w-full">Link alternative</button>
            </form>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">Linked alternatives</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $alternatives->count() }} linked parts</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr><th>Part number</th><th>Name</th><th>Status</th><th>Linked by</th><th class="text-end">Action</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($alternatives as $alt)
                            <tr>
                                <td><a href="{{ route('panel.parts.edit', $alt->part_number) }}" class="mono font-semibold text-primary-700 hover:underline dark:text-primary-300">{{ $alt->part_number }}</a></td>
                                <td>
                                    <div class="font-medium text-slate-800 dark:text-slate-100">{{ $alt->name_en }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $alt->name_ar ?: '—' }}</div>
                                </td>
                                <td><span @class(['badge', 'badge-success' => $alt->is_active, 'badge-muted' => ! $alt->is_active])>{{ $alt->is_active ? 'active' : 'inactive' }}</span></td>
                                <td class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $alt->created_by ?: 'system' }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('panel.parts.alternatives.destroy', [$part, $alt->part_number]) }}" class="inline" onsubmit="return confirm('Unlink this alternative? This only removes the link.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-sm text-danger-600">Unlink</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500 dark:text-slate-400">No alternative parts linked.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
