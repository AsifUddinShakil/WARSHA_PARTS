<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeoIpCache extends Model
{
    protected $table = 'geoip_cache';

    protected $primaryKey = 'ip';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['ip', 'country_code', 'source', 'resolved_at'];
}
