<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarMakeAlternativeName extends Model
{
    protected $fillable = [
        'make_id',
        'locale',
        'name',
        'created_by',
    ];

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'make_id', 'make_id');
    }
}
