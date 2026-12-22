<?php

namespace App\Http\Resources\Car;

use App\Models\CarMakeConditionFactor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarMakeConditionFactor */
class CarMakeConditionFactorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'make_id' => $this->make_id,
            'condition_code' => $this->condition_code,
            'factor' => $this->factor,
        ];
    }
}
