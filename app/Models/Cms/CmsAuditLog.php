<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Model;

class CmsAuditLog extends Model
{
    public const CREATED_AT = 'occurred_at';

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'action',
        'entity',
        'entity_id',
        'changes',
        'actor',
        'occurred_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
