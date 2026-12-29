<?php

namespace App\Models\Qa;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QaTicket extends Model
{
    use HasUuids;

    protected $primaryKey = 'ticket_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'test_id',
        'provider',
        'url',
        'created_by',
    ];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['ticket_id'];
    }

    public function testCase(): BelongsTo
    {
        return $this->belongsTo(QaTestCase::class, 'test_id', 'test_id');
    }
}
