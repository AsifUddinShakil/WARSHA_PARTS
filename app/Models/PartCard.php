<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PartCard extends Model
{
    protected $primaryKey = 'card_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'card_id',
        'category_id',
        'name_id',
        'feature_id',
        'option_id',
        'alias_id',
        'location_id',
        'is_electrical',
        'is_active',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (! $model->getAttribute($model->getKeyName())) {
                $model->setAttribute($model->getKeyName(), (string) Str::uuid());
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_electrical' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function parts(): HasMany
    {
        return $this->hasMany(Part::class, 'card_id', 'card_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PartCategory::class, 'category_id', 'category_id');
    }

    public function name(): BelongsTo
    {
        return $this->belongsTo(PartName::class, 'name_id', 'name_id');
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(PartFeature::class, 'feature_id', 'feature_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(PartOption::class, 'option_id', 'option_id');
    }

    public function alias(): BelongsTo
    {
        return $this->belongsTo(PartAlias::class, 'alias_id', 'alias_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(PartLocation::class, 'location_id', 'location_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'email');
    }
}
