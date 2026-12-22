<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarMarketPrice extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'car_id',
        'year',
        'price_amount',
        'currency_code',
        'priced_at',
        'source',
        'created_by',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'price_amount' => 'decimal:2',
            'priced_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(CarVariant::class, 'car_id', 'car_id');
    }
}
