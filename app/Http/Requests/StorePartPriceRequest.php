<?php

namespace App\Http\Requests;

class StorePartPriceRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'price_amount' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
            'effective_date' => ['required', 'date_format:Y-m-d'],
            'source' => ['nullable', 'string', 'max:50'],
        ];
    }
}
