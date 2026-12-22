<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageService extends Model
{
    protected $table = 'package_services';

    public $timestamps = false;

    protected $fillable = [
        'package_id', 'service_key', 'quota_total', 'counts_against_quota',
        'is_active', 'created_at', 'updated_at',
    ];

    protected $casts = [
        'quota_total' => 'integer',
        'counts_against_quota' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ApiService::class, 'service_key', 'service_key');
    }
}
