<?php

namespace App\Http\Requests\Monitoring;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreAlertRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'alert_id' => ['prohibited'],
            'created_by' => ['prohibited'],
            'resolved_by' => ['prohibited'],
            'service' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(['risk', 'issue'])],
            'priority' => ['sometimes', Rule::in(['L', 'M', 'H', 'C'])],
            'service_key' => ['prohibited'],
        ];
    }
}
