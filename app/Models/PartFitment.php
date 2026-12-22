<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartFitment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'part_number',
        'fitment_level',
        'make_id',
        'model_id',
        'car_variant_id',
        'target_key',
        'notes',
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

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class, 'part_number', 'part_number');
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'make_id', 'make_id');
    }

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'model_id', 'model_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(CarVariant::class, 'car_variant_id', 'car_id');
    }
}
