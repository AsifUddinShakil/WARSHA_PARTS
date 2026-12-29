<?php

namespace App\Services\Blog\Queries;

use App\Models\Blog\BlogPost;
use Illuminate\Support\Str;

class BlogDetailQuery
{
    public function __invoke(string $key, bool $onlyActive = false): BlogPost
    {
        return BlogPost::query()
            ->with('images')
            ->withCount('images')
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->where(function ($query) use ($key): void {
                if (Str::isUuid($key)) {
                    $query->where('blog_id', $key)->orWhere('permalink', $key);
                } else {
                    $query->where('permalink', $key);
                }
            })
            ->firstOrFail();
    }
}
