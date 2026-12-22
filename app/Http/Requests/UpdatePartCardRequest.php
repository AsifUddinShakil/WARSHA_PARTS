<?php

namespace App\Http\Requests;

class UpdatePartCardRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'required', 'uuid', 'exists:part_categories,category_id'],
            'name_id' => ['sometimes', 'nullable', 'uuid', 'exists:part_names,name_id'],
            'feature_id' => ['sometimes', 'nullable', 'uuid', 'exists:part_features,feature_id'],
            'option_id' => ['sometimes', 'nullable', 'uuid', 'exists:part_options,option_id'],
            'alias_id' => ['sometimes', 'nullable', 'uuid', 'exists:part_aliases,alias_id'],
            'location_id' => ['sometimes', 'nullable', 'uuid', 'exists:part_locations,location_id'],
            'is_electrical' => ['sometimes', 'nullable', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
