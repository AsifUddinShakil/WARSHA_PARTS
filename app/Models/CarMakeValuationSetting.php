<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarMakeValuationSetting extends Model
{
    protected $primaryKey = 'make_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'make_id',
        'taqdeer_discount',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'taqdeer_discount' => 'decimal:4',
        ];
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'make_id', 'make_id');
    }
}
