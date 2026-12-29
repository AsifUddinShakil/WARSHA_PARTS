<?php

namespace App\Http\Requests;

use App\Models\Part;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePartPriceWithPartRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $partNumber = trim((string) $this->input('part_number', ''));
        $partExists = $partNumber !== '' && Part::query()->where('part_number', $partNumber)->exists();

        return [
            'part_number' => ['required', 'string', 'max:100'],
            'price_amount' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
            'effective_date' => ['required', 'date_format:Y-m-d'],
            'source' => ['nullable', 'string', 'max:50'],

            'create_part' => ['sometimes', 'boolean'],
            'name_en' => [Rule::requiredIf(! $partExists), 'nullable', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'card_id' => ['nullable', 'uuid', 'exists:part_cards,card_id'],
            'origin' => ['nullable', 'string', 'max:50'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'length' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $partNumber = trim((string) $this->input('part_number', ''));
            if ($partNumber === '' || $validator->errors()->has('part_number')) {
                return;
            }

            $exists = Part::query()->where('part_number', $partNumber)->exists();
            $wantsCreate = $this->boolean('create_part') || filled($this->input('name_en'));
            if (! $exists && ! $wantsCreate) {
                $validator->errors()->add('part_number', 'Part not found. Provide part details to create it, or use an existing part number.');
            }
        });
    }

    public function partExists(): bool
    {
        $partNumber = trim((string) $this->input('part_number', ''));

        return $partNumber !== '' && Part::query()->where('part_number', $partNumber)->exists();
    }
}
