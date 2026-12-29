<?php

namespace App\Http\Resources\Blog;

use App\Models\Blog\BlogImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BlogImage */
class BlogImageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'image_id' => $this->image_id,
            'blog_id' => $this->blog_id,
            'url' => $this->url,
            'position' => $this->position,
        ];
    }
}
