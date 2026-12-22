<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScbTransaction extends Model
{
    protected $primaryKey = 'requestNo';

    protected $fillable = [
        'email',
        'type',
        'units',
        'price',
        'remark',
        'date',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'units' => 'integer',
            'date' => 'datetime',
        ];
    }
}
