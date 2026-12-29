<?php

namespace App\Http\Requests\Cms;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCmsNodeRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('required_items') && is_string($this->input('required_items'))) {
            $items = array_values(array_filter(array_map('trim', explode(',', (string) $this->input('required_items')))));
            $this->merge(['required_items' => $items]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $level = Str::singular((string) $this->route('level', 'product'));

        return [
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_ar' => ['nullable', 'string', 'max:160'],
            'is_active' => ['sometimes', 'boolean'],
            'product_id' => [Rule::requiredIf($level === 'page'), 'nullable', 'uuid', 'exists:cms_products,product_id'],
            'page_id' => [Rule::requiredIf($level === 'section'), 'nullable', 'uuid', 'exists:cms_pages,page_id'],
            'section_id' => [Rule::requiredIf($level === 'template'), 'nullable', 'uuid', 'exists:cms_sections,section_id'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'required_items' => ['sometimes', 'nullable', 'array'],
            'required_items.*' => ['string', 'max:120'],
        ];
    }
}
