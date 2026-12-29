<?php

namespace App\Http\Resources\Blog;

use App\Models\Blog\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BlogPost */
class BlogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'blog_id' => $this->blog_id,
            'title' => $this->title,
            'content' => $this->content,
            'type' => $this->type,
            'tag' => $this->tag,
            'permalink' => $this->permalink,
            'is_active' => $this->is_active,
            'published_at' => optional($this->published_at)?->toDateTimeString(),
            'created_by' => $this->created_by ?? 'system',
            'updated_by' => $this->updated_by ?? 'system',
            'images_count' => $this->whenCounted('images'),
            'images' => BlogImageResource::collection($this->whenLoaded('images')),
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
