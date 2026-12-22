<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrgSubscription extends Model
{
    protected $table = 'org_subscriptions';

    public $timestamps = false;

    protected $fillable = [
        'org_id', 'package_id', 'token', 'status', 'dt_start', 'dt_expire',
        'meta', 'created_by', 'updated_by', 'created_at', 'updated_at',
    ];

    protected $casts = [
        'dt_start' => 'date:Y-m-d',
        'dt_expire' => 'date:Y-m-d',
        'meta' => 'array',
    ];

    public function org(): BelongsTo
    {
        return $this->belongsTo(Org::class, 'org_id', 'org_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(OrgSubscriptionService::class);
    }

    public function isExpired(): bool
    {
        if (! $this->dt_expire) {
            return true;
        }

        return $this->dt_expire->toDateString() < now()->toDateString();
    }

    public function isUsable(): bool
    {
        return $this->status === 'active' && ! $this->isExpired();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /** @return array<int, string> */
    public static function statuses(): array
    {
        return ['active', 'expired', 'revoked', 'suspended'];
    }
}
