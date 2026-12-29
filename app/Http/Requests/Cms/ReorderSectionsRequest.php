<?php

namespace App\Http\Requests\Cms;

use App\Http\Requests\ApiFormRequest;

class ReorderSectionsRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => ['required', 'uuid'],
        ];
    }
}
