<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateUserRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'email' => [
                'sometimes', 'required', 'email', 'max:100',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'name_en' => ['nullable', 'string', 'max:150'],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
            'org_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
