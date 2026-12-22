<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Org extends Model
{
    protected $table = 'orgs';

    protected $primaryKey = 'org_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'org_id', 'name', 'name_ar', 'state',
        'created_by', 'updated_by', 'created_at', 'updated_at',
    ];

    public function accounts(): HasMany
    {
        return $this->hasMany(OrgAccount::class, 'org_id', 'org_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(OrgSubscription::class, 'org_id', 'org_id');
    }

    public function currentSubscription(): ?OrgSubscription
    {
        return $this->subscriptions()
            ->where('status', 'active')
            ->orderByDesc('dt_expire')
            ->orderByDesc('id')
            ->first();
    }

    public function isActive(): bool
    {
        return $this->state === 'active';
    }

    /** @return array<int, string> */
    public static function states(): array
    {
        return ['active', 'inactive', 'archive'];
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('name_ar', 'like', "%{$term}%")
                ->orWhere('org_id', 'like', "%{$term}%");
        });
    }
}
