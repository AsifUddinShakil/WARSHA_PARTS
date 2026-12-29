@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'New blog post' : 'Edit blog post')
@section('subtitle', 'Content, permalink, images, and activity log')

@section('content')
    <div class="max-w-4xl space-y-6">
        <form
            method="POST"
            action="{{ $mode === 'create' ? route('panel.blog.store') : route('panel.blog.update', $post->blog_id) }}"
            class="card"
            x-data="{ images: @js(old('images', $post->images->pluck('url')->all())) }"
        >
            @csrf
            @if ($mode === 'edit')
                @method('PATCH')
            @endif

            <div class="card-header">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $mode === 'create' ? 'Create blog post' : 'Update blog post' }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Leave permalink empty to generate a unique slug automatically.</p>
                </div>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="title">Title</label>
                    <input id="title" name="title" value="{{ old('title', $post->title) }}" class="input" required>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="content">Content</label>
                    <textarea id="content" name="content" rows="8" class="input" required>{{ old('content', $post->content) }}</textarea>
                </div>
                <div>
                    <label class="label" for="permalink">Permalink</label>
                    <input id="permalink" name="permalink" value="{{ old('permalink', $post->permalink) }}" class="input font-mono" placeholder="auto-generated">
                </div>
                <div>
                    <label class="label" for="published_at">Published at</label>
                    <input id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', optional($post->published_at)?->format('Y-m-d\TH:i')) }}" class="input">
                </div>
                <div>
                    <label class="label" for="type">Type</label>
                    <input id="type" name="type" value="{{ old('type', $post->type) }}" class="input">
                </div>
                <div>
                    <label class="label" for="tag">Tag</label>
                    <input id="tag" name="tag" value="{{ old('tag', $post->tag) }}" class="input">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200 sm:col-span-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-brand-600" @checked(old('is_active', $post->is_active))>
                    Active
                </label>

                <div class="sm:col-span-2">
                    <div class="mb-2 flex items-center justify-between">
                        <label class="label mb-0">Images</label>
                        <button type="button" class="btn btn-ghost btn-sm" @click="images.push('')">Add image</button>
                    </div>
                    <template x-for="(url, index) in images" :key="index">
                        <div class="mb-2 flex gap-2">
                            <input type="text" name="images[]" x-model="images[index]" class="input flex-1" placeholder="Image URL">
                            <button type="button" class="btn btn-danger btn-sm" @click="images.splice(index, 1)">Remove</button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                <a href="{{ route('panel.blog.index') }}" class="btn btn-ghost btn-sm">Back</a>
                <button type="submit" class="btn btn-primary btn-sm">{{ $mode === 'create' ? 'Create post' : 'Save changes' }}</button>
            </div>
        </form>

        @if ($mode === 'edit')
            <div class="card">
                <div class="card-header"><div><h3 class="text-sm font-bold text-slate-900 dark:text-white">Activity log</h3></div></div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Action</th><th>Staff</th><th>Occurred at</th></tr></thead>
                        <tbody>
                            @forelse ($logs as $log)
                                <tr>
                                    <td>{{ $log->action }}</td>
                                    <td>{{ $log->staff ?? 'system' }}</td>
                                    <td class="text-xs">{{ optional($log->occurred_at)?->toDateTimeString() }}</td>
                                </tr>
                            @empty
                                @include('admin.partials.empty-row', ['colspan' => 3, 'message' => 'No activity logged.'])
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
