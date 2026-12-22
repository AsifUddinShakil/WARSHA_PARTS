<?php

namespace App\Http\Requests\Car;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateCarModelRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $model = $this->route('carModel');
        $makeId = $model?->make_id;

        return [
            'model_id' => ['prohibited'],
            'make_id' => ['prohibited'],
            'name_en' => ['sometimes', 'required', 'string', 'max:120', Rule::unique('car_models', 'name_en')->where(fn ($q) => $q->where('make_id', $makeId))->ignore($model?->model_id, 'model_id')],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'class' => ['nullable', 'string', 'max:50'],
            'taqdeer_discount' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
