<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarMakeRegionFactor extends Model
{
    protected $fillable = [
        'make_id',
        'region_code',
        'factor',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'factor' => 'decimal:4',
        ];
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'make_id', 'make_id');
    }
}
