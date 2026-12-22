@extends('admin.layouts.app')

@section('title', 'Part photos')
@section('subtitle', 'All part photos')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Part photos</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $photos->total() }} photos. Open a part to add/review photos.</p>
            </div>
            <a href="{{ route('panel.parts.index') }}" class="btn btn-primary btn-sm">Open parts</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.part-photos.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Part number or photo type">
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a href="{{ route('panel.part-photos.index') }}" class="btn btn-ghost">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Part</th>
                        <th>Type</th>
                        <th>Approved</th>
                        <th>Source</th>
                        <th>Created by</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($photos as $photo)
                        <tr>
                            <td class="mono">{{ $photo->photo_id }}</td>
                            <td class="mono font-semibold"><a class="text-brand-600 hover:underline" href="{{ route('panel.parts.photos.index', $photo->part_number) }}">{{ $photo->part_number }}</a></td>
                            <td class="mono">{{ $photo->photo_code }}</td>
                            <td>
                                @if (is_null($photo->is_approved))
                                    <span class="badge badge-muted">pending</span>
                                @elseif ($photo->is_approved)
                                    <span class="badge badge-success">approved</span>
                                @else
                                    <span class="badge badge-danger">rejected</span>
                                @endif
                            </td>
                            <td>{{ $photo->source ?: '-' }}</td>
                            <td class="mono text-xs">{{ $photo->created_by ?: 'system' }}</td>
                            <td class="text-end">
                                <a href="{{ route('panel.parts.photos.index', $photo->part_number) }}" class="btn btn-ghost btn-sm">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-sm text-slate-500 dark:text-slate-400">No photos found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($photos->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $photos->links() }}</div>
        @endif
    </div>
@endsection
