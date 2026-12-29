<?php

namespace App\Http\Requests\Cms;

use App\Http\Requests\ApiFormRequest;

class UpdateCmsNodeRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'name_en' => ['sometimes', 'required', 'string', 'max:160'],
            'name_ar' => ['nullable', 'string', 'max:160'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'required_items' => ['sometimes', 'nullable', 'array'],
            'required_items.*' => ['string', 'max:120'],
        ];
    }
}
