<?php

namespace App\Http\Resources;

use App\Models\PartPrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PartPrice */
class PartPriceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'price_id' => $this->price_id,
            'part_number' => $this->part_number,
            'price_amount' => $this->price_amount,
            'currency_code' => $this->currency_code,
            'effective_date' => optional($this->effective_date)?->toDateString(),
            'source' => $this->source,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
