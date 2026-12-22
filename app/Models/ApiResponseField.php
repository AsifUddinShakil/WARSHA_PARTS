<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiResponseField extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'service_key',
        'field_key',
        'label',
        'sort_order',
        'is_active',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'is_active' => 'bool',
        'sort_order' => 'int',
    ];
}
