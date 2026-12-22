<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrgSubscriptionService extends Model
{
    protected $table = 'org_subscription_services';

    public $timestamps = false;

    protected $fillable = [
        'org_subscription_id', 'service_key', 'quota_total', 'quota_used',
        'counts_against_quota', 'status', 'dt_start', 'dt_expire',
        'created_at', 'updated_at',
    ];

    protected $casts = [
        'quota_total' => 'integer',
        'quota_used' => 'integer',
        'counts_against_quota' => 'boolean',
        'dt_start' => 'date:Y-m-d',
        'dt_expire' => 'date:Y-m-d',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(OrgSubscription::class, 'org_subscription_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ApiService::class, 'service_key', 'service_key');
    }

    public function remaining(): ?int
    {
        return $this->quota_total === null ? null : max(0, $this->quota_total - $this->quota_used);
    }
}
