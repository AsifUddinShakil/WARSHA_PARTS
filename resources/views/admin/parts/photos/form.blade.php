@extends('admin.layouts.app')

@section('title', 'New photo · '.$part->part_number)
@section('subtitle', 'Part photo')

@section('content')
    <div class="max-w-3xl">
        <form method="POST" action="{{ route('panel.parts.photos.store', $part) }}" enctype="multipart/form-data" class="card" x-data="{ mode: @js(old('image') ? 'base64' : 'file') }">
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
                    <span class="label">Image source</span>
                    <div class="mt-2 flex flex-wrap gap-4 text-sm text-slate-700 dark:text-slate-200">
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="image_source" value="file" x-model="mode" class="h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                            Upload file
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="image_source" value="base64" x-model="mode" class="h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-400 dark:border-slate-600 dark:bg-slate-800">
                            Base64 / data URL
                        </label>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">Choose one option. The image is stored in `part_photo_payloads.photo_data`.</p>
                </div>

                <div x-show="mode === 'file'">
                    <label class="label" for="photo_file">Image file</label>
                    <input id="photo_file" name="photo_file" type="file" accept="image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp" class="input" :required="mode === 'file'" :disabled="mode !== 'file'">
                    <p class="mt-1 text-xs text-slate-400">JPEG, PNG, GIF, or WEBP. Max 5 MB.</p>
                </div>

                <div x-show="mode === 'base64'" x-cloak>
                    <label class="label" for="image">Image data (base64)</label>
                    <textarea id="image" name="image" rows="8" class="input font-mono text-xs" :required="mode === 'base64'" :disabled="mode !== 'base64'" placeholder="Base64 or data:image/...;base64,...">{{ old('image') }}</textarea>
                    <p class="mt-1 text-xs text-slate-400">Paste raw base64 or a full data URL.</p>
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
