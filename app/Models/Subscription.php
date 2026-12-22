<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $table = 'subscriptions';

    public $timestamps = false;

    protected $fillable = ['account', 'service_key', 'dt_start', 'dt_expire', 'is_active', 'note', 'created_by', 'updated_by', 'created_at', 'updated_at'];

    protected $casts = [
        'is_active' => 'boolean',
        'dt_start' => 'date:Y-m-d',
        'dt_expire' => 'date:Y-m-d',
    ];
}
