<?php

namespace App\Services\Blog\Actions;

use App\Models\Blog\BlogLog;
use App\Models\Blog\BlogPost;
use Illuminate\Support\Facades\DB;

class DeleteBlog
{
    public function __invoke(BlogPost $blog, string $actor): void
    {
        DB::transaction(function () use ($blog, $actor): void {
            $blogId = $blog->blog_id;
            $blog->images()->delete();
            $blog->delete();

            BlogLog::query()->create([
                'section' => 'blog',
                'action' => 'Delete Blog',
                'reference_key' => $blogId,
                'staff' => $actor,
                'occurred_at' => now(),
            ]);
        });
    }
}
