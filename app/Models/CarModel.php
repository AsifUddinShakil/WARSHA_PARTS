<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarModel extends Model
{
    use HasUuids;

    protected $primaryKey = 'model_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'make_id',
        'name_en',
        'name_ar',
        'class',
        'taqdeer_discount',
        'is_active',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'taqdeer_discount' => 'decimal:4',
            'is_active' => 'boolean',
        ];
    }

    public function uniqueIds(): array
    {
        return ['model_id'];
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(CarMake::class, 'make_id', 'make_id');
    }

    public function alternativeNames(): HasMany
    {
        return $this->hasMany(CarModelAlternativeName::class, 'model_id', 'model_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(CarVariant::class, 'model_id', 'model_id');
    }
}
