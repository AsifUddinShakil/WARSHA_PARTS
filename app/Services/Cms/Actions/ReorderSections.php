<?php

namespace App\Services\Cms\Actions;

use App\Models\Cms\CmsAuditLog;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsSection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderSections
{
    /** @param list<string> $sectionIds */
    public function __invoke(CmsPage $page, array $sectionIds, string $actor): void
    {
        DB::transaction(function () use ($page, $sectionIds, $actor): void {
            $sections = CmsSection::query()
                ->where('page_id', $page->page_id)
                ->whereIn('section_id', $sectionIds)
                ->get()
                ->keyBy('section_id');

            if ($sections->count() !== count($sectionIds)) {
                throw ValidationException::withMessages([
                    'section_ids' => ['All section IDs must belong to this page.'],
                ]);
            }

            foreach (array_values($sectionIds) as $position => $sectionId) {
                $sections[$sectionId]->update(['position' => $position, 'updated_by' => $actor]);
            }

            CmsAuditLog::query()->create([
                'action' => 'sections.reorder',
                'entity' => 'page',
                'entity_id' => $page->page_id,
                'changes' => ['section_ids' => $sectionIds],
                'actor' => $actor,
                'occurred_at' => now(),
            ]);
        });
    }
}
