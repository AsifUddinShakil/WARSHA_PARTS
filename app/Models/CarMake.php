<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CarMake extends Model
{
    use HasUuids;

    protected $primaryKey = 'make_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'name_en',
        'name_ar',
        'is_active',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function uniqueIds(): array
    {
        return ['make_id'];
    }

    public function alternativeNames(): HasMany
    {
        return $this->hasMany(CarMakeAlternativeName::class, 'make_id', 'make_id');
    }

    public function models(): HasMany
    {
        return $this->hasMany(CarModel::class, 'make_id', 'make_id');
    }

    public function valuationSetting(): HasOne
    {
        return $this->hasOne(CarMakeValuationSetting::class, 'make_id', 'make_id');
    }

    public function regionFactors(): HasMany
    {
        return $this->hasMany(CarMakeRegionFactor::class, 'make_id', 'make_id');
    }

    public function conditionFactors(): HasMany
    {
        return $this->hasMany(CarMakeConditionFactor::class, 'make_id', 'make_id');
    }
}
