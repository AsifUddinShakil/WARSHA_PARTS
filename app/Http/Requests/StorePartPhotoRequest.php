<?php

namespace App\Http\Requests;

class StorePartPhotoRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'photo_code' => ['required', 'string', 'max:100', 'exists:photo_types,photo_code'],
            'image' => ['required', 'string'],
            'source' => ['nullable', 'string', 'max:50'],
            'mime_type' => ['nullable', 'string', 'max:100'],
            'is_approved' => ['nullable', 'boolean'],
        ];
    }
}
