<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhotoType extends Model
{
    protected $primaryKey = 'photo_code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['photo_code', 'name_en', 'name_ar', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
