<?php

namespace App\Http\Requests\Monitoring;

use App\Http\Requests\ApiFormRequest;

class RunCheckRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
