<?php

namespace App\Services\Cms\Actions;

use App\Models\Cms\CmsAuditLog;
use App\Models\Cms\CmsTemplate;
use App\Models\Cms\CmsTemplateDatum;
use App\Services\Cms\RequiredItemsValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveTemplateData
{
    public function __construct(private readonly RequiredItemsValidator $validator) {}

    /** @param array<string, mixed> $data */
    public function __invoke(CmsTemplate $template, array $data, string $actor): CmsTemplateDatum
    {
        $presentData = $data['present_data'] ?? [];
        $requiredItems = is_array($template->required_items) ? $template->required_items : [];
        $missing = $this->validator->missing($requiredItems, $presentData);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'present_data' => ['Missing required items: '.implode(', ', $missing)],
            ]);
        }

        return DB::transaction(function () use ($template, $presentData, $actor): CmsTemplateDatum {
            $latest = $template->data()->first();
            $datum = CmsTemplateDatum::query()->create([
                'data_id' => (string) Str::uuid(),
                'template_id' => $template->template_id,
                'previous_data' => $latest?->present_data,
                'present_data' => $presentData,
                'version' => ($latest?->version ?? 0) + 1,
                'created_by' => $actor,
                'updated_by' => $actor,
            ]);

            CmsAuditLog::query()->create([
                'action' => 'template_data.save',
                'entity' => 'template_data',
                'entity_id' => $datum->data_id,
                'changes' => ['previous_data' => $datum->previous_data, 'present_data' => $presentData],
                'actor' => $actor,
                'occurred_at' => now(),
            ]);

            return $datum;
        });
    }
}
