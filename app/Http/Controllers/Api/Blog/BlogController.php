<?php

namespace App\Http\Controllers\Api\Blog;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\Blog\StoreBlogRequest;
use App\Http\Requests\Blog\UpdateBlogRequest;
use App\Http\Resources\Blog\BlogLogResource;
use App\Http\Resources\Blog\BlogResource;
use App\Models\Blog\BlogLog;
use App\Models\Blog\BlogPost;
use App\Services\Blog\Actions\CreateBlog;
use App\Services\Blog\Actions\DeleteBlog;
use App\Services\Blog\Actions\UpdateBlog;
use App\Services\Blog\Queries\BlogDetailQuery;
use App\Services\Blog\Queries\BlogIndexQuery;
use App\Services\Parts\ActorResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlogController extends ResponseController
{
    public function __construct(
        private readonly ActorResolver $actorResolver,
        private readonly BlogIndexQuery $indexQuery,
        private readonly BlogDetailQuery $detailQuery,
        private readonly CreateBlog $createBlog,
        private readonly UpdateBlog $updateBlog,
        private readonly DeleteBlog $deleteBlog,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = ($this->indexQuery)($request->query());

        return $this->paginated(
            $paginator->through(fn (BlogPost $post) => (new BlogResource($post))->resolve()),
            'Blog posts fetched successfully'
        );
    }

    public function store(StoreBlogRequest $request): JsonResponse
    {
        $post = ($this->createBlog)($request->validated(), $this->actorResolver->requireEmail($request));

        return $this->created((new BlogResource($post))->resolve(), 'Blog post created successfully');
    }

    public function show(string $blog): JsonResponse
    {
        $post = ($this->detailQuery)($blog);

        return $this->success((new BlogResource($post))->resolve(), 'Blog post fetched successfully');
    }

    public function update(UpdateBlogRequest $request, string $blog): JsonResponse
    {
        $post = ($this->detailQuery)($blog);
        $post = ($this->updateBlog)($post, $request->validated(), $this->actorResolver->requireEmail($request));

        return $this->success((new BlogResource($post))->resolve(), 'Blog post updated successfully');
    }

    public function destroy(string $blog, Request $request): JsonResponse
    {
        $post = ($this->detailQuery)($blog);
        ($this->deleteBlog)($post, $this->actorResolver->requireEmail($request));

        return $this->success(null, 'Blog post deleted successfully');
    }

    public function logs(string $blog): JsonResponse
    {
        $post = ($this->detailQuery)($blog);
        $logs = BlogLog::query()
            ->where('reference_key', $post->blog_id)
            ->orderByDesc('occurred_at')
            ->get();

        return $this->success(BlogLogResource::collection($logs)->resolve(), 'Blog logs fetched successfully');
    }
}
