<?php

namespace App\Http\Resources;

use App\Models\PartCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PartCard */
class PartCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'card_id' => $this->card_id,
            'category_id' => $this->category_id,
            'name_id' => $this->name_id,
            'feature_id' => $this->feature_id,
            'option_id' => $this->option_id,
            'alias_id' => $this->alias_id,
            'location_id' => $this->location_id,
            'is_electrical' => $this->is_electrical,
            'is_active' => $this->is_active,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
