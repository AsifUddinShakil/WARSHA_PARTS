<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAuditLog extends Model
{
    protected $table = 'admin_audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_email',
        'action',
        'entity',
        'entity_id',
        'changes',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'changes' => 'array',
    ];
}
