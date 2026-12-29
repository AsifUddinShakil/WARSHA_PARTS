<?php

namespace App\Models\Blog;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogPost extends Model
{
    use HasUuids;

    protected $primaryKey = 'blog_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'title',
        'content',
        'type',
        'tag',
        'permalink',
        'is_active',
        'published_at',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['blog_id'];
    }

    public function images(): HasMany
    {
        return $this->hasMany(BlogImage::class, 'blog_id', 'blog_id')->orderBy('position');
    }
}
