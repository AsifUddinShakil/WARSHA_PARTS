<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class ApiFormRequest extends FormRequest
{
    /**
     * API requests are authorized by middleware / route guards, not here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Keep validation failures inside the same envelope as every other
     * API response instead of Laravel's default {message, errors} shape.
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->is('api/*')) {
            throw new HttpResponseException(response()->json([
                'status' => 422,
                'message' => 'Validation failed',
                'data' => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
