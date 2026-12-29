<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

class StorePartPhotoRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'photo_code' => ['required', 'string', 'max:100', 'exists:photo_types,photo_code'],
            'image' => ['nullable', 'string', 'required_without:photo_file'],
            'photo_file' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120', 'required_without:image'],
            'source' => ['nullable', 'string', 'max:50'],
            'mime_type' => ['nullable', 'string', 'max:100'],
            'is_approved' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->hasFile('photo_file') && filled($this->input('image'))) {
                $validator->errors()->add('image', 'Provide either an image file or base64 image data, not both.');
            }
        });
    }

    public function photoPayload(): string
    {
        if ($this->hasFile('photo_file')) {
            $file = $this->file('photo_file');
            $mime = $file?->getMimeType() ?: 'application/octet-stream';

            return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file->getRealPath()));
        }

        return (string) $this->validated('image');
    }

    public function resolvedMimeType(): ?string
    {
        $mime = $this->validated('mime_type');
        if (filled($mime)) {
            return (string) $mime;
        }

        if ($this->hasFile('photo_file')) {
            return $this->file('photo_file')?->getMimeType();
        }

        $image = (string) $this->input('image', '');
        if (preg_match('/^data:([^;]+);base64,/', $image, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
