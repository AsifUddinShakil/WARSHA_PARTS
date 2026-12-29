<?php

namespace App\Services\Cms\Queries;

use App\Models\Cms\CmsProduct;
use Illuminate\Database\Eloquent\Collection;

class CmsTreeQuery
{
    /** @return Collection<int, CmsProduct> */
    public function __invoke(?string $productId = null, bool $onlyActive = false): Collection
    {
        return CmsProduct::query()
            ->when($productId !== null && $productId !== '', fn ($query) => $query->where('product_id', $productId))
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->with([
                'pages' => fn ($query) => $query->when($onlyActive, fn ($q) => $q->where('is_active', true)),
                'pages.sections' => fn ($query) => $query->when($onlyActive, fn ($q) => $q->where('is_active', true)),
                'pages.sections.templates' => fn ($query) => $query->when($onlyActive, fn ($q) => $q->where('is_active', true)),
                'pages.sections.templates.data',
            ])
            ->orderBy('name_en')
            ->get();
    }
}
