<?php

namespace App\Http\Requests\Car;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateCarMakeRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $make = $this->route('carMake');

        return [
            'make_id' => ['prohibited'],
            'name_en' => ['sometimes', 'required', 'string', 'max:120', Rule::unique('car_makes', 'name_en')->ignore($make?->make_id, 'make_id')],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
