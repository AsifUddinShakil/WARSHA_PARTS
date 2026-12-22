<?php

namespace App\Http\Resources;

use App\Models\Part;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Part */
class PartResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $alternatives = collect();
        if ($this->relationLoaded('alternativeLinksA') || $this->relationLoaded('alternativeLinksB')) {
            $alternatives = $this->relationLoaded('alternativeLinksA') ? $this->alternativeLinksA : collect();
            $alternatives = $alternatives->merge($this->relationLoaded('alternativeLinksB') ? $this->alternativeLinksB : collect());
        }

        return [
            'part_number' => $this->part_number,
            'card_id' => $this->card_id,
            'name_en' => $this->name_en,
            'name_ar' => $this->name_ar,
            'origin' => $this->origin,
            'weight' => $this->weight,
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'is_active' => $this->is_active,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
            'card' => $this->whenLoaded('card', fn () => new PartCardResource($this->card)),
            'latest_price' => $this->whenLoaded('latestPrice', fn () => $this->latestPrice ? new PartPriceResource($this->latestPrice) : null),
            'prices' => $this->whenLoaded('prices', fn () => PartPriceResource::collection($this->prices)),
            'alternatives' => $this->when(
                $this->relationLoaded('alternativeLinksA') || $this->relationLoaded('alternativeLinksB'),
                fn () => PartAlternativeResource::collection($alternatives->values())
            ),
            'fitments' => $this->whenLoaded('fitments', fn () => PartFitmentResource::collection($this->fitments)),
        ];
    }
}
