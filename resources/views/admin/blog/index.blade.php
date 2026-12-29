@extends('admin.layouts.app')

@section('title', 'Blog')
@section('subtitle', 'Posts, permalinks, images, and activity logs')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Blog posts</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $posts->total() }} posts</p>
            </div>
            <a href="{{ route('panel.blog.create') }}" class="btn btn-primary btn-sm">New post</a>
        </div>

        <div class="border-b border-slate-200 p-4 dark:border-slate-800">
            <form method="GET" action="{{ route('panel.blog.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[14rem] flex-1">
                    <label class="label" for="search">Search</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Title, content, or tag">
                </div>
                <div class="w-36">
                    <label class="label" for="type">Type</label>
                    <input id="type" name="type" value="{{ $filters['type'] ?? '' }}" class="input" placeholder="Type">
                </div>
                <div class="w-36">
                    <label class="label" for="tag">Tag</label>
                    <input id="tag" name="tag" value="{{ $filters['tag'] ?? '' }}" class="input" placeholder="Tag">
                </div>
                <div class="w-36">
                    <label class="label" for="is_active">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All</option>
                        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Active</option>
                        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactive</option>
                    </select>
                </div>
                <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
                <a class="btn btn-ghost btn-sm" href="{{ route('panel.blog.index') }}">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Permalink</th>
                        <th>Type / Tag</th>
                        <th>Images</th>
                        <th>Published</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posts as $post)
                        <tr>
                            <td class="font-medium text-slate-900 dark:text-white">{{ $post->title }}</td>
                            <td class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $post->permalink }}</td>
                            <td class="text-xs">{{ trim(($post->type ?? '—').' / '.($post->tag ?? '—')) }}</td>
                            <td>{{ $post->images_count }}</td>
                            <td class="text-xs">{{ optional($post->published_at)?->toDateTimeString() ?? '—' }}</td>
                            <td>@include('admin.partials.status-badge', ['active' => $post->is_active])</td>
                            <td class="text-end">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('panel.blog.edit', $post->blog_id) }}" class="btn btn-ghost btn-sm">Edit</a>
                                    @include('admin.partials.delete-form', [
                                        'action' => route('panel.blog.destroy', $post->blog_id),
                                        'confirm' => 'Delete this blog post?',
                                    ])
                                </div>
                            </td>
                        </tr>
                    @empty
                        @include('admin.partials.empty-row', ['colspan' => 7, 'message' => 'No blog posts found.'])
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $posts->links() }}</div>
    </div>
@endsection
