<?php

namespace App\Http\Resources\Car;

use App\Models\CarMakeValuationSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarMakeValuationSetting */
class CarMakeValuationSettingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'make_id' => $this->make_id,
            'taqdeer_discount' => $this->taqdeer_discount,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
