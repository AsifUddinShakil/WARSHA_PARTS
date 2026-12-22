<?php

namespace App\Http\Resources\Car;

use App\Models\CarMarketPrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CarMarketPrice */
class CarMarketPriceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'car_id' => $this->car_id,
            'year' => $this->year,
            'price_amount' => $this->price_amount,
            'currency_code' => $this->currency_code,
            'priced_at' => optional($this->priced_at)?->toDateTimeString(),
            'source' => $this->source,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
