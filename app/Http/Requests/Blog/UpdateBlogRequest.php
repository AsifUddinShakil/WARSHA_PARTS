<?php

namespace App\Http\Requests\Blog;

use App\Http\Requests\ApiFormRequest;

class UpdateBlogRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $routeBlog = $this->route('blog');
        $blogId = is_string($routeBlog) ? $routeBlog : $routeBlog?->blog_id;

        return [
            'blog_id' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'type' => ['nullable', 'string', 'max:60'],
            'tag' => ['nullable', 'string', 'max:120'],
            'permalink' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:blog_posts,permalink,'.$blogId.',blog_id'],
            'is_active' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'images' => ['sometimes', 'array', 'max:20'],
            'images.*' => ['required', 'string', 'max:500'],
        ];
    }
}
