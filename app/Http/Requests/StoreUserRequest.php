<?php

namespace App\Http\Requests;

class StoreUserRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
            'org_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
