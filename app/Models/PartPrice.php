<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartPrice extends Model
{
    protected $primaryKey = 'price_id';

    public $timestamps = false;

    protected $fillable = [
        'part_number',
        'price_amount',
        'currency_code',
        'effective_date',
        'source',
        'created_by',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_amount' => 'decimal:2',
            'effective_date' => 'date:Y-m-d',
            'created_at' => 'datetime',
        ];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class, 'part_number', 'part_number');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'email');
    }
}
