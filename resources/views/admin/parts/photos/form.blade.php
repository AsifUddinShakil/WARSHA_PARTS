@extends('admin.layouts.app')

@section('title', 'New photo · '.$part->part_number)
@section('subtitle', 'Part photo')

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ route('panel.parts.photos.store', $part) }}" class="card">
            @csrf
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Add photo</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $part->part_number }} · {{ $part->name_en }}</p>
                </div>
            </div>
            <div class="space-y-4 p-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="photo_code">Photo type code</label>
                        <input id="photo_code" name="photo_code" value="{{ old('photo_code') }}" class="input font-mono" required placeholder="front / rear / diagram">
                        <p class="mt-1 text-xs text-slate-400">Must exist in `photo_types.photo_code`.</p>
                    </div>
                    <div>
                        <label class="label" for="source">Source</label>
                        <input id="source" name="source" value="{{ old('source') }}" class="input" maxlength="50" placeholder="manual / supplier">
                    </div>
                </div>
                <div>
                    <label class="label" for="mime_type">MIME type</label>
                    <input id="mime_type" name="mime_type" value="{{ old('mime_type', 'image/jpeg') }}" class="input font-mono" placeholder="image/jpeg">
                </div>
                <div>
                    <label class="label" for="image">Image data</label>
                    <textarea id="image" name="image" rows="8" class="input font-mono text-xs" required placeholder="Base64 or data URL">{{ old('image') }}</textarea>
                    <p class="mt-1 text-xs text-slate-400">Stored in `part_photo_payloads.photo_data` (longText). Use base64/data URL for now.</p>
                </div>
                <div>
                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="is_approved" value="1" @checked(old('is_approved')) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                        Mark approved now (records reviewer as current user)
                    </label>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.parts.photos.index', $part) }}" class="btn btn-ghost">Cancel</a>
                <button type="submit" class="btn btn-primary">Save photo</button>
            </div>
        </form>
    </div>
@endsection
