<?php

namespace App\Services\Blog\Queries;

use App\Models\Blog\BlogPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BlogIndexQuery
{
    /** @param array<string, mixed> $filters */
    public function __invoke(array $filters = []): LengthAwarePaginator
    {
        $perPage = max(1, min((int) ($filters['per_page'] ?? 15), 100));
        $search = trim((string) ($filters['search'] ?? ''));

        return BlogPost::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%")
                        ->orWhere('tag', 'like', "%{$search}%");
                });
            })
            ->when(($filters['type'] ?? '') !== '', fn ($query) => $query->where('type', $filters['type']))
            ->when(($filters['tag'] ?? '') !== '', fn ($query) => $query->where('tag', $filters['tag']))
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null,
                fn ($query) => $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN)))
            ->when(($filters['from'] ?? '') !== '', fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(($filters['to'] ?? '') !== '', fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->withCount('images')
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->orderByDesc('blog_id')
            ->paginate($perPage);
    }
}
