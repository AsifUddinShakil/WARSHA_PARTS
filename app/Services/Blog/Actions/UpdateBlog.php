<?php

namespace App\Services\Blog\Actions;

use App\Models\Blog\BlogImage;
use App\Models\Blog\BlogLog;
use App\Models\Blog\BlogPost;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateBlog
{
    /** @param array<string, mixed> $data */
    public function __invoke(BlogPost $blog, array $data, string $actor): BlogPost
    {
        return DB::transaction(function () use ($blog, $data, $actor): BlogPost {
            $changes = [];
            foreach (['title', 'content', 'type', 'tag', 'permalink', 'published_at'] as $field) {
                if (array_key_exists($field, $data) && $data[$field] !== $blog->{$field}) {
                    $changes[$field] = $data[$field];
                }
            }

            if (array_key_exists('is_active', $data)) {
                $isActive = (bool) $data['is_active'];
                if ($isActive !== (bool) $blog->is_active) {
                    $changes['is_active'] = $isActive;
                    if ($isActive && ! array_key_exists('published_at', $changes) && $blog->published_at === null) {
                        $changes['published_at'] = now();
                    }
                }
                $changes['is_active'] = $isActive;
            }

            if ($changes !== []) {
                $changes['updated_by'] = $actor;
                $blog->update($changes);
            }

            if (array_key_exists('images', $data)) {
                $blog->images()->delete();
                foreach (array_values($data['images']) as $position => $url) {
                    BlogImage::query()->create([
                        'image_id' => (string) Str::uuid(),
                        'blog_id' => $blog->blog_id,
                        'url' => $url,
                        'position' => $position,
                    ]);
                }
                $changes['images'] = count($data['images']);
            }

            BlogLog::query()->create([
                'section' => 'blog',
                'action' => 'Update Blog',
                'reference_key' => $blog->blog_id,
                'staff' => $actor,
                'occurred_at' => now(),
            ]);

            return $blog->refresh()->load('images')->loadCount('images');
        });
    }
}
