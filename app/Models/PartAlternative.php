<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartAlternative extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'part_number_a',
        'part_number_b',
        'created_by',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function partA(): BelongsTo
    {
        return $this->belongsTo(Part::class, 'part_number_a', 'part_number');
    }

    public function partB(): BelongsTo
    {
        return $this->belongsTo(Part::class, 'part_number_b', 'part_number');
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function canonicalPair(string $partNumber, string $otherPartNumber): array
    {
        $pair = [$partNumber, $otherPartNumber];
        sort($pair, SORT_STRING);

        return [$pair[0], $pair[1]];
    }
}
