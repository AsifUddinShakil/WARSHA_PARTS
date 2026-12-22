<?php

namespace App\Http\Requests\Car;

use App\Http\Requests\ApiFormRequest;

class StoreCarMarketPriceRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'price_amount' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
            'priced_at' => ['required', 'date'],
            'source' => ['nullable', 'string', 'max:50'],
        ];
    }
}
