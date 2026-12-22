<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiResponseRoleField extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'service_key',
        'role_code',
        'field_key',
        'is_visible',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'is_visible' => 'bool',
    ];
}
