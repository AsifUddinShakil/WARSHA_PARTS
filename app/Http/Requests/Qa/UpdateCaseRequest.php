<?php

namespace App\Http\Requests\Qa;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateCaseRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'test_id' => ['prohibited'],
            'created_by' => ['prohibited'],
            'case_no' => ['sometimes', 'nullable', 'string', 'max:40', 'unique:qa_test_cases,case_no,'.$this->route('case')?->test_id.',test_id'],
            'product' => ['sometimes', 'required', 'string', 'max:120'],
            'view' => ['sometimes', 'required', 'string', 'max:255'],
            'feature_name' => ['nullable', 'string', 'max:160'],
            'feature_url' => ['nullable', 'string', 'max:500'],
            'test' => ['sometimes', 'required', 'string', 'max:255'],
            'steps' => ['nullable', 'string'],
            'expected' => ['nullable', 'string'],
            'release_version' => ['nullable', 'string', 'max:60'],
            'priority' => ['sometimes', Rule::in(['L', 'M', 'H', 'C'])],
        ];
    }
}
