<?php

namespace App\Http\Requests\Qa;

use App\Http\Requests\ApiFormRequest;

class StoreTicketRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:500'],
            'provider' => ['prohibited'],
            'created_by' => ['prohibited'],
        ];
    }
}
