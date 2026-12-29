<?php

namespace App\Services\Blog\Actions;

use App\Models\Blog\BlogImage;
use App\Models\Blog\BlogLog;
use App\Models\Blog\BlogPost;
use App\Services\Blog\PermalinkGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateBlog
{
    public function __construct(private readonly PermalinkGenerator $permalinkGenerator) {}

    /** @param array<string, mixed> $data */
    public function __invoke(array $data, string $actor): BlogPost
    {
        return DB::transaction(function () use ($data, $actor): BlogPost {
            $isActive = (bool) ($data['is_active'] ?? true);
            $blog = BlogPost::query()->create([
                'blog_id' => (string) Str::uuid(),
                'title' => $data['title'],
                'content' => $data['content'],
                'type' => $data['type'] ?? null,
                'tag' => $data['tag'] ?? null,
                'permalink' => $data['permalink'] ?? $this->permalinkGenerator->generate($data['title']),
                'is_active' => $isActive,
                'published_at' => $data['published_at'] ?? ($isActive ? now() : null),
                'created_by' => $actor,
                'updated_by' => $actor,
            ]);

            foreach (array_values($data['images'] ?? []) as $position => $url) {
                BlogImage::query()->create([
                    'image_id' => (string) Str::uuid(),
                    'blog_id' => $blog->blog_id,
                    'url' => $url,
                    'position' => $position,
                ]);
            }

            BlogLog::query()->create([
                'section' => 'blog',
                'action' => 'Add blog',
                'reference_key' => $blog->blog_id,
                'staff' => $actor,
                'occurred_at' => now(),
            ]);

            return $blog->load('images')->loadCount('images');
        });
    }
}
