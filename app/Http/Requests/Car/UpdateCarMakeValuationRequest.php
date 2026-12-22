<?php

namespace App\Http\Requests\Car;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateCarMakeValuationRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'taqdeer_discount' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'region_factors' => ['sometimes', 'array'],
            'region_factors.*.region_code' => ['required_with:region_factors', 'string', Rule::in(['east', 'west', 'central', 'north', 'south'])],
            'region_factors.*.factor' => ['required_with:region_factors', 'numeric'],
            'condition_factors' => ['sometimes', 'array'],
            'condition_factors.*.condition_code' => ['required_with:condition_factors', 'string', Rule::in(['accident_none', 'accident_front', 'accident_rear', 'accident_side', 'accident_sides', 'paint_full', 'paint_sides', 'paint_bumper'])],
            'condition_factors.*.factor' => ['required_with:condition_factors', 'numeric'],
        ];
    }
}
