<?php

namespace App\Services\Cms\Actions;

use App\Models\Cms\CmsAuditLog;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsSection;
use App\Models\Cms\CmsTemplate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCmsNode
{
    /** @param array<string, mixed> $data */
    public function __invoke(string $level, array $data, string $actor): Model
    {
        return DB::transaction(function () use ($level, $data, $actor): Model {
            $attributes = ['created_by' => $actor, 'updated_by' => $actor];

            $node = match ($level) {
                'product' => CmsProduct::query()->create($attributes + [
                    'product_id' => (string) Str::uuid(),
                    'name_en' => $data['name_en'],
                    'name_ar' => $data['name_ar'] ?? null,
                    'is_active' => (bool) ($data['is_active'] ?? true),
                ]),
                'page' => CmsPage::query()->create($attributes + [
                    'page_id' => (string) Str::uuid(),
                    'product_id' => $data['product_id'],
                    'name_en' => $data['name_en'],
                    'name_ar' => $data['name_ar'] ?? null,
                    'is_active' => (bool) ($data['is_active'] ?? true),
                ]),
                'section' => CmsSection::query()->create($attributes + [
                    'section_id' => (string) Str::uuid(),
                    'page_id' => $data['page_id'],
                    'name_en' => $data['name_en'],
                    'name_ar' => $data['name_ar'] ?? null,
                    'position' => (int) ($data['position'] ?? 0),
                    'is_active' => (bool) ($data['is_active'] ?? true),
                ]),
                'template' => CmsTemplate::query()->create($attributes + [
                    'template_id' => (string) Str::uuid(),
                    'section_id' => $data['section_id'],
                    'name_en' => $data['name_en'],
                    'name_ar' => $data['name_ar'] ?? null,
                    'required_items' => $data['required_items'] ?? null,
                    'is_active' => (bool) ($data['is_active'] ?? true),
                ]),
                default => throw new \InvalidArgumentException("Unsupported CMS level: {$level}"),
            };

            CmsAuditLog::query()->create([
                'action' => "{$level}.create",
                'entity' => $level,
                'entity_id' => (string) $node->getKey(),
                'changes' => ['after' => $node->only(['name_en', 'name_ar', 'is_active'])],
                'actor' => $actor,
                'occurred_at' => now(),
            ]);

            return $node;
        });
    }
}
