<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarVariant extends Model
{
    use HasUuids;

    protected $primaryKey = 'car_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'model_id',
        'year_from',
        'year_to',
        'engine',
        'trim',
        'is_active',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'year_from' => 'integer',
            'year_to' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function uniqueIds(): array
    {
        return ['car_id'];
    }

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'model_id', 'model_id');
    }

    public function marketPrices(): HasMany
    {
        return $this->hasMany(CarMarketPrice::class, 'car_id', 'car_id');
    }

    public function fitments(): HasMany
    {
        return $this->hasMany(PartFitment::class, 'car_variant_id', 'car_id');
    }
}
