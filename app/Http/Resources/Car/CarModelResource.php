<?php

namespace App\Http\Resources\Car;

use App\Models\CarModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarModel */
class CarModelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'model_id' => $this->model_id,
            'make_id' => $this->make_id,
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'class' => $this->class,
            'taqdeer_discount' => $this->taqdeer_discount,
            'is_active' => $this->is_active,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
            'make' => $this->whenLoaded('make', fn () => new CarMakeResource($this->make)),
            'alternative_names' => CarModelAlternativeNameResource::collection($this->whenLoaded('alternativeNames')),
        ];
    }
}
