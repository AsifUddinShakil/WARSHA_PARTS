<?php

namespace App\Models\Monitoring;

use Illuminate\Database\Eloquent\Model;

class MonitorCheckSnapshot extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'check_code',
        'total',
        'sample',
        'checked_by',
        'checked_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'sample' => 'array',
            'checked_at' => 'datetime',
        ];
    }
}
