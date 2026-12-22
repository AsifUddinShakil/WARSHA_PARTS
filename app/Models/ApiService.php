<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiService extends Model
{
    protected $table = 'api_services';

    protected $primaryKey = 'service_key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['service_key', 'service_name', 'route_name', 'method', 'is_active', 'created_at', 'updated_at'];

    protected $casts = ['is_active' => 'boolean'];
}
