<?php

namespace App\Http\Resources\Qa;

use App\Models\Qa\QaTestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QaTestCase */
class QaCaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'test_id' => $this->test_id,
            'case_no' => $this->case_no,
            'product' => $this->product,
            'view' => $this->view,
            'view_path' => $this->view_path,
            'feature_name' => $this->feature_name,
            'feature_url' => $this->feature_url,
            'test' => $this->test,
            'steps' => $this->steps,
            'expected' => $this->expected,
            'release_version' => $this->release_version,
            'priority' => $this->priority,
            'created_by' => $this->created_by ?? 'system',
            'runs_count' => $this->whenCounted('runs'),
            'passed_runs_count' => $this->whenCounted('passed_runs'),
            'tickets' => $this->whenLoaded('tickets', fn () => $this->tickets->map(fn ($ticket): array => [
                'ticket_id' => $ticket->ticket_id,
                'provider' => $ticket->provider,
                'url' => $ticket->url,
            ])->values()->all()),
            'created_at' => optional($this->created_at)?->toDateTimeString(),
            'updated_at' => optional($this->updated_at)?->toDateTimeString(),
        ];
    }
}
