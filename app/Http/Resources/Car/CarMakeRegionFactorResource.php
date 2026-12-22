<?php

namespace App\Http\Resources\Car;

use App\Models\CarMakeRegionFactor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarMakeRegionFactor */
class CarMakeRegionFactorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'make_id' => $this->make_id,
            'region_code' => $this->region_code,
            'factor' => $this->factor,
        ];
    }
}
