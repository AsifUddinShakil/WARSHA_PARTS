<?php

namespace App\Http\Requests\Car;

use App\Http\Requests\ApiFormRequest;

class CarMarketPriceQuoteRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'Account' => ['required', 'string'],
            'Car_Id' => ['required', 'string'],
            'Year' => ['nullable'],
            'condAccident' => ['required', 'string'],
            'condMilage' => ['required', 'string'],
            'condStatus' => ['required', 'string'],
            'region' => ['required', 'string'],
        ];
    }
}
