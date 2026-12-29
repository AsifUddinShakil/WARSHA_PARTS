<?php

namespace App\Http\Resources\Blog;

use App\Models\Blog\BlogLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BlogLog */
class BlogLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'section' => $this->section,
            'action' => $this->action,
            'reference_key' => $this->reference_key,
            'staff' => $this->staff ?? 'system',
            'occurred_at' => optional($this->occurred_at)?->toDateTimeString(),
        ];
    }
}
