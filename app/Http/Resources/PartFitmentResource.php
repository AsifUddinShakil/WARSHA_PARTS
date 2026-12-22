<?php

namespace App\Http\Resources;

use App\Http\Resources\Car\CarMakeResource;
use App\Http\Resources\Car\CarModelResource;
use App\Http\Resources\Car\CarVariantResource;
use App\Models\PartFitment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PartFitment */
class PartFitmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'part_number' => $this->part_number,
            'fitment_level' => $this->fitment_level,
            'make_id' => $this->make_id,
            'model_id' => $this->model_id,
            'car_variant_id' => $this->car_variant_id,
            'notes' => $this->notes,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'make' => $this->whenLoaded('make', fn () => new CarMakeResource($this->make)),
            'model' => $this->whenLoaded('carModel', fn () => new CarModelResource($this->carModel)),
            'variant' => $this->whenLoaded('variant', fn () => new CarVariantResource($this->variant)),
        ];
    }
}
