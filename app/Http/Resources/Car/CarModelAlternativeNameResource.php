<?php

namespace App\Http\Resources\Car;

use App\Models\CarModelAlternativeName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarModelAlternativeName */
class CarModelAlternativeNameResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'model_id' => $this->model_id,
            'locale' => $this->locale,
            'name' => $this->name,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
