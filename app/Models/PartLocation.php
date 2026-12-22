<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PartLocation extends Model
{
    protected $primaryKey = 'location_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['location_id', 'name_en', 'name_ar', 'is_active'];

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
        return ['is_active' => 'boolean'];
    }
}
