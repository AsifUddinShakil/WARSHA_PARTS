<?php

namespace App\Models\Monitoring;

use Illuminate\Database\Eloquent\Model;

class MonitorCounter extends Model
{
    protected $primaryKey = 'counter_key';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    public const UPDATED_AT = 'updated_at';

    /** @var list<string> */
    protected $fillable = [
        'counter_key',
        'value',
        'updated_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['value' => 'integer'];
    }
}
