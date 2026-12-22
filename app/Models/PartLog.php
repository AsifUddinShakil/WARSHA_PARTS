<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'part_number',
        'action',
        'message',
        'meta',
        'actor_email',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class, 'part_number', 'part_number');
    }
}
