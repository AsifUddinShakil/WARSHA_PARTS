<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsProduct extends Model
{
    use HasUuids;

    protected $primaryKey = 'product_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'name_en',
        'name_ar',
        'is_active',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['product_id'];
    }

    public function pages(): HasMany
    {
        return $this->hasMany(CmsPage::class, 'product_id', 'product_id')->orderBy('name_en');
    }
}
