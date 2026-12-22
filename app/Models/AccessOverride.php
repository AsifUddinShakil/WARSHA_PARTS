<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessOverride extends Model
{
    protected $table = 'access_overrides';

    public $timestamps = false;

    protected $fillable = ['email', 'rules', 'is_active', 'reason', 'created_by', 'updated_by', 'created_at', 'updated_at'];

    protected $casts = ['rules' => 'array', 'is_active' => 'boolean'];
}
