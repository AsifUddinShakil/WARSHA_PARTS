<?php

namespace App\Models\Qa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QaTestRun extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'test_id',
        'is_passed',
        'remark',
        'tester',
        'file_name',
        'vid_url',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_passed' => 'boolean'];
    }

    public function testCase(): BelongsTo
    {
        return $this->belongsTo(QaTestCase::class, 'test_id', 'test_id');
    }
}
