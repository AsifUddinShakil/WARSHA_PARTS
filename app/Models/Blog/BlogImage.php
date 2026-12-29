<?php

namespace App\Models\Blog;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogImage extends Model
{
    use HasUuids;

    protected $primaryKey = 'image_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'blog_id',
        'url',
        'position',
    ];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['image_id'];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_id', 'blog_id');
    }
}
