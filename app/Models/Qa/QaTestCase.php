<?php

namespace App\Models\Qa;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaTestCase extends Model
{
    use HasUuids;

    protected $primaryKey = 'test_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'case_no',
        'product',
        'view',
        'view_path',
        'feature_name',
        'feature_url',
        'test',
        'steps',
        'expected',
        'release_version',
        'priority',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['view_path' => 'array'];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['test_id'];
    }

    public function runs(): HasMany
    {
        return $this->hasMany(QaTestRun::class, 'test_id', 'test_id')->latest();
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(QaTicket::class, 'test_id', 'test_id');
    }
}
