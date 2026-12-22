<?php

namespace App\Http\Resources;

use App\Models\PartAlternative;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PartAlternative */
class PartAlternativeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $routePart = $request->route('part');
        $partNumber = is_string($routePart) ? $routePart : (string) ($routePart?->part_number ?? '');
        $other = $this->part_number_a === $partNumber ? $this->partB : $this->partA;

        return [
            'part_number' => $other?->part_number ?? ($this->part_number_a === $partNumber ? $this->part_number_b : $this->part_number_a),
            'name_en' => $other?->name_en,
            'name_ar' => $other?->name_ar,
            'is_active' => $other?->is_active,
            'linked_by' => $this->created_by ?? 'system',
            'linked_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
