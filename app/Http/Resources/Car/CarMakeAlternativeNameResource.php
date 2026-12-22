<?php

namespace App\Http\Resources\Car;

use App\Models\CarMakeAlternativeName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarMakeAlternativeName */
class CarMakeAlternativeNameResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'make_id' => $this->make_id,
            'locale' => $this->locale,
            'name' => $this->name,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
