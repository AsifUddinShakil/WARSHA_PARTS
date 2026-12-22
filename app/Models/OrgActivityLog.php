<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrgActivityLog extends Model
{
    protected $table = 'org_activity_logs';

    public $timestamps = false;

    protected $fillable = [
        'request_id', 'idempotency_key', 'org_id', 'org_account_email', 'org_subscription_id',
        'service_key', 'action', 'event', 'result', 'http_status', 'ip',
        'user_agent', 'quota_before', 'quota_after', 'meta', 'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'http_status' => 'integer',
        'quota_before' => 'integer',
        'quota_after' => 'integer',
    ];

    public function org(): BelongsTo
    {
        return $this->belongsTo(Org::class, 'org_id', 'org_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(OrgSubscription::class, 'org_subscription_id');
    }
}
