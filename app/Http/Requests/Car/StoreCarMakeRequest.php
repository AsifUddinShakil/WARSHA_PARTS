<?php

namespace App\Http\Requests\Car;

use App\Http\Requests\ApiFormRequest;

class StoreCarMakeRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'make_id' => ['prohibited'],
            'name_en' => ['required', 'string', 'max:120', 'unique:car_makes,name_en'],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
