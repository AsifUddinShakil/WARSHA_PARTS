<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiServiceDependency extends Model
{
    protected $table = 'api_service_dependencies';

    public $timestamps = false;

    protected $fillable = ['parent_service_key', 'child_service_key', 'is_active', 'created_at'];

    protected $casts = ['is_active' => 'boolean'];
}
