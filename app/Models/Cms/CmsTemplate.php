<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsTemplate extends Model
{
    use HasUuids;

    protected $primaryKey = 'template_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'section_id',
        'name_en',
        'name_ar',
        'required_items',
        'is_active',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'required_items' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['template_id'];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(CmsSection::class, 'section_id', 'section_id');
    }

    public function data(): HasMany
    {
        return $this->hasMany(CmsTemplateDatum::class, 'template_id', 'template_id')->orderByDesc('version');
    }
}
