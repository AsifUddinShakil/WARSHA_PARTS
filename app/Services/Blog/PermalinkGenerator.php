<?php

namespace App\Services\Blog;

use App\Models\Blog\BlogPost;
use Illuminate\Support\Str;

class PermalinkGenerator
{
    public function generate(string $title, ?string $blogId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'blog-post';
        }

        $candidate = $base;
        $suffix = 2;

        while ($this->exists($candidate, $blogId)) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function exists(string $permalink, ?string $blogId): bool
    {
        return BlogPost::query()
            ->where('permalink', $permalink)
            ->when($blogId !== null, fn ($query) => $query->where('blog_id', '!=', $blogId))
            ->exists();
    }
}
