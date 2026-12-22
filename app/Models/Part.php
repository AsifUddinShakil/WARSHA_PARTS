<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Part extends Model
{
    protected $primaryKey = 'part_number';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'part_number',
        'card_id',
        'name_en',
        'name_ar',
        'origin',
        'weight',
        'length',
        'width',
        'height',
        'is_active',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:3',
            'length' => 'decimal:3',
            'width' => 'decimal:3',
            'height' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(PartCard::class, 'card_id', 'card_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(PartPrice::class, 'part_number', 'part_number');
    }

    public function latestPrice(): HasOne
    {
        return $this->hasOne(PartPrice::class, 'part_number', 'part_number')->latestOfMany([
            'effective_date' => 'max',
            'price_id' => 'max',
        ]);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PartPhoto::class, 'part_number', 'part_number');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PartLog::class, 'part_number', 'part_number');
    }

    public function alternativeLinksA(): HasMany
    {
        return $this->hasMany(PartAlternative::class, 'part_number_a', 'part_number');
    }

    public function alternativeLinksB(): HasMany
    {
        return $this->hasMany(PartAlternative::class, 'part_number_b', 'part_number');
    }

    public function fitments(): HasMany
    {
        return $this->hasMany(PartFitment::class, 'part_number', 'part_number');
    }
}
