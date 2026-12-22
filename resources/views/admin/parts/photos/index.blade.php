@extends('admin.layouts.app')

@section('title', 'Photos · '.$part->part_number)
@section('subtitle', 'Part photos')

@section('content')
    <div class="space-y-4">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Photos for {{ $part->part_number }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $part->name_en }} · metadata in `part_photos`, payload in `part_photo_payloads`</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('panel.parts.index') }}" class="btn btn-ghost btn-sm">Back</a>
                    <a href="{{ route('panel.parts.photos.create', $part) }}" class="btn btn-primary btn-sm">New photo</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Approved</th>
                            <th>Source</th>
                            <th>Created by</th>
                            <th>Reviewed by</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($photos as $photo)
                            <tr>
                                <td class="mono">{{ $photo->photo_id }}</td>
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
                                <td>{{ $photo->source ?: '—' }}</td>
                                <td class="mono text-xs">{{ $photo->created_by ?: 'system' }}</td>
                                <td class="mono text-xs">{{ $photo->reviewed_by ?: '—' }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        <form method="POST" action="{{ route('panel.parts.photos.approve', [$part, $photo]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_approved" value="1">
                                            <button type="submit" class="btn btn-ghost btn-sm">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('panel.parts.photos.approve', [$part, $photo]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_approved" value="0">
                                            <button type="submit" class="btn btn-ghost btn-sm">Reject</button>
                                        </form>
                                        <form method="POST" action="{{ route('panel.parts.photos.destroy', [$part, $photo]) }}" onsubmit="return confirm('Delete this photo?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-ghost btn-sm text-danger-600">Delete</button>
                                        </form>
                                    </div>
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
    </div>
@endsection
