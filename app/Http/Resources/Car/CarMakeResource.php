<?php

namespace App\Http\Resources\Car;

use App\Models\CarMake;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarMake */
class CarMakeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'make_id' => $this->make_id,
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'is_active' => $this->is_active,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
            'alternative_names' => CarMakeAlternativeNameResource::collection($this->whenLoaded('alternativeNames')),
            'valuation_setting' => $this->whenLoaded('valuationSetting', fn () => $this->valuationSetting ? new CarMakeValuationSettingResource($this->valuationSetting) : null),
            'region_factors' => CarMakeRegionFactorResource::collection($this->whenLoaded('regionFactors')),
            'condition_factors' => CarMakeConditionFactorResource::collection($this->whenLoaded('conditionFactors')),
        ];
    }
}
