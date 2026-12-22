<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScbUser extends Model
{
    protected $fillable = [
        'email',
        'name',
        'mobile',
        'quota_pricing',
        'quota_catalog',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quota_pricing' => 'integer',
            'quota_catalog' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
