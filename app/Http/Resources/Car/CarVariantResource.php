<?php

namespace App\Http\Resources\Car;

use App\Models\CarVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarVariant */
class CarVariantResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'car_id' => $this->car_id,
            'model_id' => $this->model_id,
            'year_from' => $this->year_from,
            'year_to' => $this->year_to,
            'engine' => $this->engine,
            'trim' => $this->trim,
            'is_active' => $this->is_active,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
            'model' => $this->whenLoaded('carModel', fn () => new CarModelResource($this->carModel)),
        ];
    }
}
