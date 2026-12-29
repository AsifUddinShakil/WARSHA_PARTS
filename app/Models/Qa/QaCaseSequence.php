<?php

namespace App\Models\Qa;

use Illuminate\Database\Eloquent\Model;

class QaCaseSequence extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'product',
        'sequence_date',
        'last_no',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'last_no' => 'integer',
        ];
    }
}
