<?php

namespace App\Http\Requests\Qa;

use App\Http\Requests\ApiFormRequest;

class StoreTestRunRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_passed' => ['required', 'boolean'],
            'remark' => ['nullable', 'string'],
            'vid_url' => ['nullable', 'string', 'max:500'],
            'evidence' => ['nullable', 'file', 'mimes:jpeg,jpg,png,gif', 'max:3072'],
            'created_by' => ['prohibited'],
            'tester' => ['prohibited'],
        ];
    }
}
