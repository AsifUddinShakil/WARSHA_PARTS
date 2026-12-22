<?php

namespace App\Http\Resources;

use App\Models\PartPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PartPhoto */
class PartPhotoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $payload = $this->whenLoaded('payload', fn () => $this->payload);

        return [
            'photo_id' => $this->photo_id,
            'part_number' => $this->part_number,
            'photo_code' => $this->photo_code,
            'source' => $this->source,
            'image' => $payload?->photo_data,
            'mime_type' => $payload?->mime_type,
            'is_approved' => $this->is_approved,
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => optional($this->reviewed_at)?->toDateTimeString(),
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
