<?php

namespace App\Services\Cms\Actions;

use App\Models\Cms\CmsAuditLog;
use App\Models\Cms\CmsSection;
use App\Models\Cms\CmsTemplate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UpdateCmsNode
{
    /** @param array<string, mixed> $data */
    public function __invoke(Model $node, array $data, string $actor): Model
    {
        return DB::transaction(function () use ($node, $data, $actor): Model {
            $allowed = ['name_en', 'name_ar', 'is_active'];
            if ($node instanceof CmsSection) {
                $allowed[] = 'position';
            }
            if ($node instanceof CmsTemplate) {
                $allowed[] = 'required_items';
            }

            $before = [];
            $changes = [];
            foreach ($allowed as $field) {
                if (! array_key_exists($field, $data)) {
                    continue;
                }
                $value = $field === 'is_active' ? (bool) $data[$field] : $data[$field];
                if ($field === 'position') {
                    $value = (int) $value;
                }
                if ($value !== $node->{$field}) {
                    $before[$field] = $node->{$field};
                    $changes[$field] = $value;
                }
            }

            if ($changes !== []) {
                $changes['updated_by'] = $actor;
                $node->update($changes);

                CmsAuditLog::query()->create([
                    'action' => 'cms.update',
                    'entity' => class_basename($node),
                    'entity_id' => (string) $node->getKey(),
                    'changes' => ['before' => $before, 'after' => $changes],
                    'actor' => $actor,
                    'occurred_at' => now(),
                ]);
            }

            return $node->refresh();
        });
    }
}
