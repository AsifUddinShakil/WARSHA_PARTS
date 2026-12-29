<?php

namespace App\Models\Qa;

use Illuminate\Database\Eloquent\Model;

class QaTestLog extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'account',
        'method',
        'payload',
        'ticket_url',
        'state',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'state' => 'boolean',
        ];
    }
}
