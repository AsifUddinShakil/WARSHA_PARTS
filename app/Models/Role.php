<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';

    public $timestamps = false;

    protected $fillable = ['code', 'name', 'description', 'priority', 'is_active', 'created_by', 'updated_by', 'created_at', 'updated_at'];

    protected $casts = ['is_active' => 'boolean', 'priority' => 'integer'];
}
