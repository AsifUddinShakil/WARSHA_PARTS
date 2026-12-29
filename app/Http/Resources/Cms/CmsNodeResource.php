<?php

namespace App\Http\Resources\Cms;

use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsSection;
use App\Models\Cms\CmsTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CmsProduct|CmsPage|CmsSection|CmsTemplate */
class CmsNodeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            $this->getKeyName() => $this->getKey(),
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'is_active' => $this->is_active,
            'position' => $this->when(isset($this->position), $this->position),
            'required_items' => $this->when(isset($this->required_items), $this->required_items),
            'created_by' => $this->created_by ?? 'system',
            'updated_by' => $this->updated_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
