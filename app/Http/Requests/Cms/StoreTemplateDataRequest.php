<?php

namespace App\Http\Requests\Cms;

use App\Http\Requests\ApiFormRequest;

class StoreTemplateDataRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('present_data') && $this->filled('present_data_json')) {
            $decoded = json_decode((string) $this->input('present_data_json'), true);
            if (is_array($decoded)) {
                $this->merge(['present_data' => $decoded]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'present_data' => ['required', 'array'],
            'present_data_json' => ['nullable', 'string'],
        ];
    }
}
