<?php

namespace App\Http\Requests\Car;

use App\Http\Requests\ApiFormRequest;

class StoreCarVariantRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'car_id' => ['prohibited'],
            'model_id' => ['required', 'uuid', 'exists:car_models,model_id'],
            'year_from' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'year_to' => ['nullable', 'integer', 'min:1900', 'max:2100', 'gte:year_from'],
            'engine' => ['nullable', 'string', 'max:100'],
            'trim' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
