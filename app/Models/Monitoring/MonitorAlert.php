<?php

namespace App\Models\Monitoring;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MonitorAlert extends Model
{
    use HasUuids;

    protected $primaryKey = 'alert_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'service',
        'type',
        'priority',
        'status',
        'dt_logged',
        'dt_resolved',
        'created_by',
        'resolved_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'dt_logged' => 'datetime',
            'dt_resolved' => 'datetime',
        ];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['alert_id'];
    }
}
