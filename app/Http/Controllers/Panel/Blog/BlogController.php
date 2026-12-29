<?php

namespace App\Http\Controllers\Panel\Blog;

use App\Http\Controllers\Panel\PanelController;
use App\Http\Requests\Blog\StoreBlogRequest;
use App\Http\Requests\Blog\UpdateBlogRequest;
use App\Models\Blog\BlogLog;
use App\Models\Blog\BlogPost;
use App\Services\Blog\Actions\CreateBlog;
use App\Services\Blog\Actions\DeleteBlog;
use App\Services\Blog\Actions\UpdateBlog;
use App\Services\Blog\Queries\BlogDetailQuery;
use App\Services\Blog\Queries\BlogIndexQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends PanelController
{
    public function __construct(
        private readonly BlogIndexQuery $indexQuery,
        private readonly BlogDetailQuery $detailQuery,
        private readonly CreateBlog $createBlog,
        private readonly UpdateBlog $updateBlog,
        private readonly DeleteBlog $deleteBlog,
    ) {}

    public function index(Request $request): View
    {
        $posts = ($this->indexQuery)($request->query());

        return view('admin.blog.index', [
            'posts' => $posts->appends($request->query()),
            'filters' => $request->only(['search', 'type', 'tag', 'is_active', 'from', 'to']),
        ]);
    }

    public function create(): View
    {
        return view('admin.blog.form', [
            'post' => new BlogPost(['is_active' => true]),
            'mode' => 'create',
        ]);
    }

    public function store(StoreBlogRequest $request): RedirectResponse
    {
        $post = ($this->createBlog)($request->validated(), $this->actor());
        $this->audit('blog.create', 'blog', $post->blog_id, ['title' => $post->title]);

        return redirect()->route('panel.blog.edit', $post)->with('status', 'Blog post created.');
    }

    public function edit(string $blog): View
    {
        $post = ($this->detailQuery)($blog);
        $logs = BlogLog::query()->where('reference_key', $post->blog_id)->orderByDesc('occurred_at')->limit(20)->get();

        return view('admin.blog.form', [
            'post' => $post,
            'mode' => 'edit',
            'logs' => $logs,
        ]);
    }

    public function update(UpdateBlogRequest $request, string $blog): RedirectResponse
    {
        $post = ($this->detailQuery)($blog);
        ($this->updateBlog)($post, $request->validated(), $this->actor());
        $this->audit('blog.update', 'blog', $post->blog_id);

        return redirect()->route('panel.blog.edit', $post)->with('status', 'Blog post updated.');
    }

    public function destroy(string $blog): RedirectResponse
    {
        $post = ($this->detailQuery)($blog);
        $id = $post->blog_id;
        ($this->deleteBlog)($post, $this->actor());
        $this->audit('blog.delete', 'blog', $id);

        return redirect()->route('panel.blog.index')->with('status', 'Blog post deleted.');
    }
}
