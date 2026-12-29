<?php

namespace App\Http\Resources\Qa;

use App\Models\Qa\QaTestRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QaTestRun */
class QaTestRunResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'test_id' => $this->test_id,
            'is_passed' => $this->is_passed,
            'remark' => $this->remark,
            'tester' => $this->tester ?? 'system',
            'file_name' => $this->file_name,
            'vid_url' => $this->vid_url,
            'created_by' => $this->created_by ?? 'system',
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
