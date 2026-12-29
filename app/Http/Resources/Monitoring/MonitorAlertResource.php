<?php

namespace App\Http\Resources\Monitoring;

use App\Models\Monitoring\MonitorAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MonitorAlert */
class MonitorAlertResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'alert_id' => $this->alert_id,
            'service' => $this->service,
            'type' => $this->type,
            'priority' => $this->priority,
            'status' => $this->status,
            'dt_logged' => optional($this->dt_logged)?->toDateTimeString(),
            'dt_resolved' => optional($this->dt_resolved)?->toDateTimeString(),
            'created_by' => $this->created_by ?? 'system',
            'resolved_by' => $this->resolved_by,
            'created_at' => optional($this->created_at)?->toDateTimeString(),
        ];
    }
}
