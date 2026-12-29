<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsPage extends Model
{
    use HasUuids;

    protected $primaryKey = 'page_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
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
        return ['page_id'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(CmsProduct::class, 'product_id', 'product_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CmsSection::class, 'page_id', 'page_id')->orderBy('position')->orderBy('name_en');
    }
}
