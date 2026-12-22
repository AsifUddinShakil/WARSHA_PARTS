<?php

namespace App\Http\Requests;

class StorePartCardRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'card_id' => ['prohibited'],
            'category_id' => ['required', 'uuid', 'exists:part_categories,category_id'],
            'name_id' => ['nullable', 'uuid', 'exists:part_names,name_id'],
            'feature_id' => ['nullable', 'uuid', 'exists:part_features,feature_id'],
            'option_id' => ['nullable', 'uuid', 'exists:part_options,option_id'],
            'alias_id' => ['nullable', 'uuid', 'exists:part_aliases,alias_id'],
            'location_id' => ['nullable', 'uuid', 'exists:part_locations,location_id'],
            'is_electrical' => ['nullable', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
