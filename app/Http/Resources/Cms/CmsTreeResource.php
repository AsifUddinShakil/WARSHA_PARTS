<?php

namespace App\Http\Resources\Cms;

use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CmsProduct */
class CmsTreeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'product_id' => $this->product_id,
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'is_active' => $this->is_active,
            'pages' => $this->whenLoaded('pages', fn () => $this->pages->map(fn ($page): array => [
                'page_id' => $page->page_id,
                'name_en' => $page->name_en,
                'name_ar' => $page->name_ar,
                'is_active' => $page->is_active,
                'sections' => $page->sections->map(fn ($section): array => [
                    'section_id' => $section->section_id,
                    'name_en' => $section->name_en,
                    'name_ar' => $section->name_ar,
                    'position' => $section->position,
                    'is_active' => $section->is_active,
                    'templates' => $section->templates->map(fn (CmsTemplate $template): array => [
                        'template_id' => $template->template_id,
                        'name_en' => $template->name_en,
                        'name_ar' => $template->name_ar,
                        'required_items' => $template->required_items,
                        'is_active' => $template->is_active,
                        'data' => $template->data->map(fn ($datum): array => [
                            'data_id' => $datum->data_id,
                            'version' => $datum->version,
                            'previous_data' => $datum->previous_data,
                            'present_data' => $datum->present_data,
                            'created_by' => $datum->created_by ?? 'system',
                            'created_at' => optional($datum->created_at)?->toDateTimeString(),
                        ])->values()->all(),
                    ])->values()->all(),
                ])->values()->all(),
            ])->values()->all()),
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
