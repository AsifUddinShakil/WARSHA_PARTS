<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarModelAlternativeName extends Model
{
    protected $fillable = [
        'model_id',
        'locale',
        'name',
        'created_by',
    ];

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class, 'model_id', 'model_id');
    }
}
