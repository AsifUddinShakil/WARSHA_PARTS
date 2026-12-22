<?php

namespace App\Http\Resources;

use App\Models\PartLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PartLog */
class PartLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'part_number' => $this->part_number,
            'action' => $this->action,
            'message' => $this->message,
            'meta' => $this->meta,
            'actor_email' => $this->actor_email ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
