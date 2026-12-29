<?php

namespace App\Models\Blog;

use Illuminate\Database\Eloquent\Model;

class BlogLog extends Model
{
    public const CREATED_AT = 'occurred_at';

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'section',
        'action',
        'reference_key',
        'staff',
        'occurred_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
