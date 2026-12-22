<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $table = 'packages';

    public $timestamps = false;

    protected $fillable = ['name', 'description', 'is_active', 'created_by', 'updated_by', 'created_at', 'updated_at'];

    protected $casts = ['is_active' => 'boolean'];

    public function services(): HasMany
    {
        return $this->hasMany(PackageService::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(OrgSubscription::class);
    }
}
