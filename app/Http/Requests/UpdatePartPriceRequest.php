<?php

namespace App\Http\Requests;

class UpdatePartPriceRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'price_amount' => ['sometimes', 'required', 'numeric', 'min:0'],
            'currency_code' => ['sometimes', 'required', 'string', 'size:3'],
            'effective_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'source' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}
