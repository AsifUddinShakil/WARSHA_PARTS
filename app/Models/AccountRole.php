<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountRole extends Model
{
    protected $table = 'account_roles';

    public $timestamps = false;

    protected $fillable = ['email', 'role_id', 'is_active', 'assigned_by', 'reason', 'created_at', 'updated_at'];

    protected $casts = ['is_active' => 'boolean'];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}
