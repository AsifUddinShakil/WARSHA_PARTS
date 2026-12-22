<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PartPhoto extends Model
{
    protected $primaryKey = 'photo_id';

    public $timestamps = false;

    protected $fillable = [
        'part_number',
        'photo_code',
        'source',
        'is_approved',
        'reviewed_by',
        'reviewed_at',
        'created_by',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'reviewed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class, 'part_number', 'part_number');
    }

    public function photoType(): BelongsTo
    {
        return $this->belongsTo(PhotoType::class, 'photo_code', 'photo_code');
    }

    public function payload(): HasOne
    {
        return $this->hasOne(PartPhotoPayload::class, 'photo_id', 'photo_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'email');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'email');
    }
}
