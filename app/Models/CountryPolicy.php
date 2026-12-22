<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CountryPolicy extends Model
{
    protected $table = 'country_policies';

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['code', 'name_en', 'name_ar', 'is_active', 'updated_by', 'updated_at'];

    protected $casts = ['is_active' => 'boolean'];

    public $timestamps = false;
}
