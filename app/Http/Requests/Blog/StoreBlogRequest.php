<?php

namespace App\Http\Requests\Blog;

use App\Http\Requests\ApiFormRequest;

class StoreBlogRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'blog_id' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'type' => ['nullable', 'string', 'max:60'],
            'tag' => ['nullable', 'string', 'max:120'],
            'permalink' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:blog_posts,permalink'],
            'is_active' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'images' => ['sometimes', 'array', 'max:20'],
            'images.*' => ['required', 'string', 'max:500'],
        ];
    }
}
