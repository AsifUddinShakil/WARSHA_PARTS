<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiResponsePackageField extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'package_id',
        'service_key',
        'field_key',
        'is_visible',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'is_visible' => 'bool',
        'package_id' => 'int',
    ];
}
