<?php

namespace App\Http\Requests\Qa;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreCaseRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'test_id' => ['prohibited'],
            'case_no' => ['prohibited'],
            'created_by' => ['prohibited'],
            'product' => ['required', 'string', 'max:120'],
            'view' => ['required', 'string', 'max:255'],
            'feature_name' => ['nullable', 'string', 'max:160'],
            'feature_url' => ['nullable', 'string', 'max:500'],
            'test' => ['required', 'string', 'max:255'],
            'steps' => ['nullable', 'string'],
            'expected' => ['nullable', 'string'],
            'release_version' => ['nullable', 'string', 'max:60'],
            'priority' => ['sometimes', Rule::in(['L', 'M', 'H', 'C'])],
        ];
    }
}
